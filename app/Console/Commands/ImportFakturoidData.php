<?php

namespace App\Console\Commands;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Fakturoid\FakturoidClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportFakturoidData extends Command
{
    protected $signature = 'fakturoid:import
        {--slug= : Fakturoid account slug (z adresy app.fakturoid.cz/<slug>/...)}
        {--client-id= : OAuth Client ID (Nastavení > Uživatelský účet > OAuth)}
        {--client-secret= : OAuth Client Secret}
        {--user= : ID nebo e-mail lokálního uživatele, kterému se data přiřadí}
        {--document-type=regular : Typ dokladů k importu (regular, proforma, correction, tax_document, all)}
        {--skip-clients : Přeskočit import klientů}
        {--skip-invoices : Přeskočit import faktur}';

    protected $description = 'Naimportuje klienty a faktury z Fakturoid API do této aplikace';

    private const COUNTRY_NAMES = [
        'CZ' => 'Česká republika',
        'SK' => 'Slovensko',
        'AT' => 'Rakousko',
        'DE' => 'Německo',
        'PL' => 'Polsko',
    ];

    public function handle(): int
    {
        $slug = $this->option('slug') ?: $this->ask('Fakturoid account slug (z URL app.fakturoid.cz/<slug>/...)');
        $clientId = $this->option('client-id') ?: $this->secret('OAuth Client ID');
        $clientSecret = $this->option('client-secret') ?: $this->secret('OAuth Client Secret');

        $userAgent = config('services.fakturoid.user_agent');

        if (! $userAgent) {
            $this->error('Nastav FAKTUROID_USER_AGENT v .env, např. "Faktury (tvuj@email.cz)" — Fakturoid API to vyžaduje.');

            return self::FAILURE;
        }

        $user = $this->resolveUser();

        if (! $user) {
            return self::FAILURE;
        }

        $this->info("Importuji pro uživatele: {$user->name} ({$user->email})");

        $client = new FakturoidClient($clientId, $clientSecret, $slug, $userAgent);

        $clientIdMap = [];

        if (! $this->option('skip-clients')) {
            try {
                $clientIdMap = $this->importClients($client, $user);
            } catch (Throwable $e) {
                $this->error('Import klientů selhal: '.$e->getMessage());

                return self::FAILURE;
            }
        } else {
            $clientIdMap = Client::query()
                ->where('user_id', $user->id)
                ->whereNotNull('fakturoid_id')
                ->pluck('id', 'fakturoid_id')
                ->all();
        }

        if (! $this->option('skip-invoices')) {
            try {
                $this->importInvoices($client, $user, $clientIdMap);
            } catch (Throwable $e) {
                $this->error('Import faktur selhal: '.$e->getMessage());

                return self::FAILURE;
            }
        }

        $this->info('Hotovo.');

        return self::SUCCESS;
    }

    private function resolveUser(): ?User
    {
        $option = $this->option('user');

        if ($option) {
            $user = is_numeric($option)
                ? User::find((int) $option)
                : User::where('email', $option)->first();

            if (! $user) {
                $this->error("Uživatel '{$option}' nenalezen.");

                return null;
            }

            return $user;
        }

        $users = User::orderBy('id')->get();

        if ($users->isEmpty()) {
            $this->error('V aplikaci není žádný uživatel. Nejdřív se zaregistruj přes web.');

            return null;
        }

        if ($users->count() === 1) {
            return $users->first();
        }

        $labels = $users->map(fn (User $u) => "{$u->id}: {$u->name} ({$u->email})")->all();
        $choice = $this->choice('Ke kterému uživateli data přiřadit?', $labels);
        $id = (int) explode(':', $choice)[0];

        return $users->firstWhere('id', $id);
    }

    /**
     * @return array<int, int> map of fakturoid subject id => local client id
     */
    private function importClients(FakturoidClient $client, User $user): array
    {
        $map = [];
        $count = 0;

        $this->info('Importuji klienty...');

        foreach ($client->paginate('/subjects.json') as $subject) {
            $local = $user->clients()->updateOrCreate(
                ['fakturoid_id' => $subject['id']],
                [
                    'name' => $subject['name'] ?? $subject['full_name'] ?? 'Bez jména',
                    'ico' => $subject['registration_no'] ?? null,
                    'dic' => $subject['vat_no'] ?? null,
                    'address_street' => $subject['street'] ?? null,
                    'address_city' => $subject['city'] ?? null,
                    'address_zip' => $subject['zip'] ?? null,
                    'address_country' => $this->countryName($subject['country'] ?? null),
                    'email' => $subject['email'] ?? null,
                    'phone' => $subject['phone'] ?? null,
                    'note' => $subject['private_note'] ?? null,
                ]
            );

            $map[$subject['id']] = $local->id;
            $count++;
        }

        $this->info("Klienti: {$count} zpracováno.");

        return $map;
    }

    private function importInvoices(FakturoidClient $client, User $user, array $clientIdMap): void
    {
        $count = 0;
        $skippedNoClient = 0;

        $query = [];
        if ($this->option('document-type') !== 'all') {
            $query['document_type'] = $this->option('document-type');
        }

        $this->info('Importuji faktury...');

        foreach ($client->paginate('/invoices.json', $query) as $data) {
            $localClientId = $clientIdMap[$data['subject_id']] ?? null;

            if (! $localClientId) {
                $skippedNoClient++;

                continue;
            }

            DB::transaction(function () use ($data, $user, $localClientId) {
                $invoice = $user->invoices()->updateOrCreate(
                    ['fakturoid_id' => $data['id']],
                    [
                        'client_id' => $localClientId,
                        'number' => (string) $data['number'],
                        'variable_symbol' => $data['variable_symbol'] ?? null,
                        'status' => $this->mapStatus($data['status'] ?? null),
                        'issue_date' => $data['issued_on'] ?? now()->toDateString(),
                        'due_date' => $data['due_on'] ?? $data['issued_on'] ?? now()->toDateString(),
                        'paid_date' => $data['paid_on'] ?? null,
                        'currency' => $data['currency'] ?? 'CZK',
                        'payment_method' => $this->mapPaymentMethod($data['payment_method'] ?? null),
                        'note' => $data['note'] ?? null,
                    ]
                );

                $invoice->items()->delete();

                foreach (($data['lines'] ?? []) as $index => $line) {
                    $invoice->items()->create([
                        'description' => $line['name'] ?? '',
                        'quantity' => $line['quantity'] ?? 1,
                        'unit' => $line['unit_name'] ?? null,
                        'unit_price' => $line['unit_price'] ?? 0,
                        'vat_rate' => $line['vat_rate'] ?? 0,
                        'position' => $index,
                    ]);
                }

                $invoice->load('items');
                $invoice->recalculateTotals();
                $invoice->save();
            });

            $count++;
        }

        $this->info("Faktury: {$count} naimportováno, {$skippedNoClient} přeskočeno (chybí přiřazený klient).");
    }

    private function mapStatus(?string $status): InvoiceStatus
    {
        return match ($status) {
            'paid' => InvoiceStatus::Paid,
            'cancelled', 'uncollectible' => InvoiceStatus::Cancelled,
            'sent', 'overdue' => InvoiceStatus::Sent,
            default => InvoiceStatus::Draft,
        };
    }

    private function mapPaymentMethod(?string $method): PaymentMethod
    {
        return match ($method) {
            'cash' => PaymentMethod::Cash,
            'card', 'card_online' => PaymentMethod::Card,
            default => PaymentMethod::BankTransfer,
        };
    }

    private function countryName(?string $code): string
    {
        if (! $code) {
            return 'Česká republika';
        }

        return self::COUNTRY_NAMES[strtoupper($code)] ?? $code;
    }
}
