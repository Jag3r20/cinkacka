<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title>Faktura {{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        .mb-4 { margin-bottom: 16px; }
        .mb-6 { margin-bottom: 24px; }
        .text-right { text-align: right; }
        .text-muted { color: #6b7280; }
        .header-table td { vertical-align: top; }
        .box { background: #f9fafb; padding: 10px; border-radius: 4px; }
        .items-table th { text-align: left; border-bottom: 1px solid #d1d5db; padding: 6px 4px; font-size: 10px; text-transform: uppercase; color: #6b7280; }
        .items-table td { padding: 6px 4px; border-bottom: 1px solid #e5e7eb; }
        .totals-table td { padding: 3px 0; }
        .totals-table .label { color: #6b7280; }
        .totals-table .grand { font-weight: bold; font-size: 14px; border-top: 1px solid #d1d5db; padding-top: 6px; }
        .footer { margin-top: 30px; font-size: 10px; color: #6b7280; white-space: pre-line; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; }
    </style>
</head>
<body>
    <table class="header-table mb-6">
        <tr>
            <td style="width: 50%;">
                <h1>Faktura {{ $invoice->number }}</h1>
                <p class="text-muted">
                    Variabilní symbol: {{ $invoice->variable_symbol ?: $invoice->number }}
                </p>
            </td>
            <td style="width: 50%;" class="text-right">
                <p>Datum vystavení: <strong>{{ $invoice->issue_date->format('d.m.Y') }}</strong></p>
                <p>Datum splatnosti: <strong>{{ $invoice->due_date->format('d.m.Y') }}</strong></p>
                @if ($invoice->paid_date)
                    <p>Datum úhrady: <strong>{{ $invoice->paid_date->format('d.m.Y') }}</strong></p>
                @endif
            </td>
        </tr>
    </table>

    <table class="mb-6">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <p class="text-muted" style="margin-bottom: 4px;">Dodavatel</p>
                <div class="box">
                    <strong>{{ $profile?->name }}</strong><br>
                    @if ($profile?->address_street){{ $profile->address_street }}<br>@endif
                    @if ($profile?->address_city || $profile?->address_zip){{ $profile->address_zip }} {{ $profile->address_city }}<br>@endif
                    {{ $profile?->address_country }}<br>
                    @if ($profile?->ico)IČO: {{ $profile->ico }}<br>@endif
                    @if ($profile?->dic)DIČ: {{ $profile->dic }}<br>@endif
                    @if ($profile?->email){{ $profile->email }}<br>@endif
                    @if ($profile?->phone){{ $profile->phone }}@endif
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <p class="text-muted" style="margin-bottom: 4px;">Odběratel</p>
                <div class="box">
                    <strong>{{ $invoice->client->name }}</strong><br>
                    @if ($invoice->client->address_street){{ $invoice->client->address_street }}<br>@endif
                    @if ($invoice->client->address_city || $invoice->client->address_zip){{ $invoice->client->address_zip }} {{ $invoice->client->address_city }}<br>@endif
                    {{ $invoice->client->address_country }}<br>
                    @if ($invoice->client->ico)IČO: {{ $invoice->client->ico }}<br>@endif
                    @if ($invoice->client->dic)DIČ: {{ $invoice->client->dic }}<br>@endif
                </div>
            </td>
        </tr>
    </table>

    @if ($profile?->bank_account_number || $profile?->bank_iban)
        <table class="mb-6">
            <tr>
                <td style="width: 33%;">
                    <p class="text-muted" style="margin-bottom: 2px;">Číslo účtu</p>
                    <strong>{{ $profile->bank_account_number }}</strong>
                </td>
                <td style="width: 33%;">
                    <p class="text-muted" style="margin-bottom: 2px;">IBAN</p>
                    <strong>{{ $profile->bank_iban }}</strong>
                </td>
                <td style="width: 34%;">
                    <p class="text-muted" style="margin-bottom: 2px;">Způsob platby</p>
                    <strong>{{ $invoice->payment_method?->label() }}</strong>
                </td>
            </tr>
        </table>
    @endif

    <table class="items-table mb-6">
        <thead>
            <tr>
                <th>Popis</th>
                <th class="text-right">Množství</th>
                <th class="text-right">Cena/MJ</th>
                <th class="text-right">DPH %</th>
                <th class="text-right">Celkem</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="text-right">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') ?: '0' }} {{ $item->unit }}</td>
                    <td class="text-right">{{ number_format((float) $item->unit_price, 2, ',', ' ') }}</td>
                    <td class="text-right">{{ (float) $item->vat_rate }}%</td>
                    <td class="text-right">{{ number_format($item->lineTotal(), 2, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table>
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%;">
                <table class="totals-table">
                    <tr>
                        <td class="label">Základ daně</td>
                        <td class="text-right">{{ number_format((float) $invoice->subtotal, 2, ',', ' ') }} {{ $invoice->currency }}</td>
                    </tr>
                    <tr>
                        <td class="label">DPH</td>
                        <td class="text-right">{{ number_format((float) $invoice->vat_total, 2, ',', ' ') }} {{ $invoice->currency }}</td>
                    </tr>
                    <tr>
                        <td class="grand">Celkem k úhradě</td>
                        <td class="grand text-right">{{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($invoice->note)
        <div class="footer">{{ $invoice->note }}</div>
    @endif

    @if ($invoice->footer_note)
        <div class="footer">{{ $invoice->footer_note }}</div>
    @elseif (! $profile?->is_vat_payer)
        <div class="footer">Nejsem plátce DPH.</div>
    @endif
</body>
</html>
