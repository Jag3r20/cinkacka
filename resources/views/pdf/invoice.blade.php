<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title>Faktura {{ $invoice->number }}</title>
    <style>
        @page { margin: 0; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #10153A; margin: 0; line-height: 1.45; }
        .page { padding: 0 40px 36px; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        p { margin: 0; }
        .mb-4 { margin-bottom: 16px; }
        .mb-6 { margin-bottom: 26px; }
        .text-right { text-align: right; }
        .muted { color: #656C8F; }
        .eyebrow { font-size: 8px; font-weight: bold; letter-spacing: 1.6px; text-transform: uppercase; color: #4E5FD4; margin-bottom: 6px; }
        .brand { font-size: 15px; font-weight: bold; letter-spacing: -0.3px; color: #10153A; text-transform: uppercase; }
        .number { font-size: 26px; font-weight: bold; letter-spacing: -0.6px; color: #10153A; margin-top: 2px; }
        .rule { width: 36px; height: 3px; background: #4E5FD4; margin-top: 10px; }
        .meta td { padding: 2px 0 2px 16px; }
        .meta .label { color: #656C8F; text-align: right; }
        .meta .value { font-weight: bold; text-align: right; width: 90px; }
        .box { background: #F4F6FD; padding: 14px 16px; border-radius: 10px; }
        .box strong { font-size: 12px; }
        .pay td { padding: 12px 16px; border-top: 1px solid #E2E5F0; border-bottom: 1px solid #E2E5F0; }
        .pay strong { font-size: 11px; }
        .items-table th { text-align: left; background: #F4F6FD; padding: 8px 8px; font-size: 8px; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; color: #656C8F; }
        .items-table td { padding: 9px 8px; border-bottom: 1px solid #E7EAFB; }
        .items-table .desc { color: #10153A; }
        .totals-table td { padding: 4px 0; }
        .totals-table .label { color: #656C8F; }
        .grand td { background: #050A44; color: #FFFFFF; padding: 12px 14px; }
        .grand .grand-label { font-size: 8px; font-weight: bold; letter-spacing: 1.4px; text-transform: uppercase; color: #CFD5F6; vertical-align: middle; }
        .grand .grand-value { font-size: 16px; font-weight: bold; text-align: right; }
        .footer { margin-top: 26px; font-size: 9px; color: #656C8F; white-space: pre-line; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 140px; height: 6px; padding: 0; background: #4E5FD4;"></td>
            <td style="height: 6px; padding: 0; background: #050A44;"></td>
        </tr>
    </table>

    <div class="page">
        <table class="mb-6" style="margin-top: 30px;">
            <tr>
                <td style="width: 55%;">
                    <p class="brand">{{ $profile?->name }}</p>
                    <p class="eyebrow" style="margin-top: 22px;">Faktura · daňový doklad</p>
                    <p class="number">{{ $invoice->number }}</p>
                    <div class="rule"></div>
                </td>
                <td style="width: 45%;">
                    <table class="meta">
                        <tr>
                            <td class="label">Variabilní symbol</td>
                            <td class="value">{{ $invoice->variable_symbol ?: $invoice->number }}</td>
                        </tr>
                        <tr>
                            <td class="label">Datum vystavení</td>
                            <td class="value">{{ $invoice->issue_date->format('d.m.Y') }}</td>
                        </tr>
                        <tr>
                            <td class="label">Datum splatnosti</td>
                            <td class="value">{{ $invoice->due_date->format('d.m.Y') }}</td>
                        </tr>
                        @if ($invoice->paid_date)
                            <tr>
                                <td class="label">Datum úhrady</td>
                                <td class="value">{{ $invoice->paid_date->format('d.m.Y') }}</td>
                            </tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <table class="mb-6">
            <tr>
                <td style="width: 49%;">
                    <p class="eyebrow">Dodavatel</p>
                    <div class="box">
                        <strong>{{ $profile?->name }}</strong><br>
                        @if ($profile?->address_street){{ $profile->address_street }}<br>@endif
                        @if ($profile?->address_city || $profile?->address_zip){{ $profile->address_zip }} {{ $profile->address_city }}<br>@endif
                        {{ $profile?->address_country }}<br>
                        @if ($profile?->ico)IČO: {{ $profile->ico }}<br>@endif
                        @if ($profile?->dic)DIČ: {{ $profile->dic }}<br>@endif
                        @if ($profile?->email)<span class="muted">{{ $profile->email }}</span><br>@endif
                        @if ($profile?->phone)<span class="muted">{{ $profile->phone }}</span>@endif
                    </div>
                </td>
                <td style="width: 2%;"></td>
                <td style="width: 49%;">
                    <p class="eyebrow">Odběratel</p>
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
            <table class="pay mb-6">
                <tr>
                    <td style="width: 33%; padding-left: 0;">
                        <p class="eyebrow">Číslo účtu</p>
                        <strong>{{ $profile->bank_account_number }}</strong>
                    </td>
                    <td style="width: 40%;">
                        <p class="eyebrow">IBAN</p>
                        <strong>{{ $profile->bank_iban }}</strong>
                    </td>
                    <td style="width: 27%; padding-right: 0;">
                        <p class="eyebrow">Způsob platby</p>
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
                        <td class="desc">{{ $item->description }}</td>
                        <td class="text-right">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') ?: '0' }} {{ $item->unit }}</td>
                        <td class="text-right">{{ number_format((float) $item->unit_price, 2, ',', ' ') }}</td>
                        <td class="text-right">{{ (float) $item->vat_rate }}%</td>
                        <td class="text-right"><strong>{{ number_format($item->lineTotal(), 2, ',', ' ') }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table>
            <tr>
                <td style="width: 55%;"></td>
                <td style="width: 45%;">
                    <table class="totals-table">
                        <tr>
                            <td class="label">Základ daně</td>
                            <td class="text-right">{{ number_format((float) $invoice->subtotal, 2, ',', ' ') }} {{ $invoice->currency }}</td>
                        </tr>
                        <tr>
                            <td class="label" style="padding-bottom: 10px;">DPH</td>
                            <td class="text-right" style="padding-bottom: 10px;">{{ number_format((float) $invoice->vat_total, 2, ',', ' ') }} {{ $invoice->currency }}</td>
                        </tr>
                    </table>
                    <table>
                        <tr class="grand">
                            <td class="grand-label">Celkem k úhradě</td>
                            <td class="grand-value">{{ number_format((float) $invoice->total, 2, ',', ' ') }} {{ $invoice->currency }}</td>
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
    </div>
</body>
</html>
