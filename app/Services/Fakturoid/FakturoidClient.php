<?php

namespace App\Services\Fakturoid;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FakturoidClient
{
    private const BASE = 'https://app.fakturoid.cz/api/v3';

    private ?string $token = null;

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $slug,
        private readonly string $userAgent,
    ) {}

    private function authenticate(): string
    {
        $response = Http::withHeaders([
                'User-Agent' => $this->userAgent,
                'Accept' => 'application/json',
            ])
            ->withBasicAuth($this->clientId, $this->clientSecret)
            ->asJson()
            ->post(self::BASE.'/oauth/token', [
                'grant_type' => 'client_credentials',
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                "Přihlášení k Fakturoid API selhalo ({$response->status()}): ".$response->body()
            );
        }

        $token = $response->json('access_token');

        if (! $token) {
            throw new RuntimeException('Fakturoid API nevrátilo access_token: '.$response->body());
        }

        return $token;
    }

    private function token(): string
    {
        return $this->token ??= $this->authenticate();
    }

    /**
     * GET a single page from the Fakturoid API, with one retry on an
     * expired token and a short backoff retry on rate limiting.
     */
    private function get(string $path, array $query = [], int $attempt = 1): array
    {
        $response = Http::withHeaders([
                'User-Agent' => $this->userAgent,
                'Accept' => 'application/json',
            ])
            ->withToken($this->token())
            ->get(self::BASE."/accounts/{$this->slug}".$path, $query);

        if ($response->status() === 401 && $attempt === 1) {
            $this->token = null;

            return $this->get($path, $query, $attempt + 1);
        }

        if ($response->status() === 429 && $attempt <= 3) {
            sleep(5);

            return $this->get($path, $query, $attempt + 1);
        }

        if ($response->failed()) {
            throw new RuntimeException(
                "Fakturoid API požadavek na {$path} selhal ({$response->status()}): ".$response->body()
            );
        }

        return $response->json() ?? [];
    }

    /**
     * Lazily iterate every item across all pages of a paginated endpoint.
     *
     * @return iterable<int, array>
     */
    public function paginate(string $path, array $query = []): iterable
    {
        $page = 1;

        do {
            $items = $this->get($path, [...$query, 'page' => $page]);

            foreach ($items as $item) {
                yield $item;
            }

            $page++;
        } while (count($items) > 0);
    }
}
