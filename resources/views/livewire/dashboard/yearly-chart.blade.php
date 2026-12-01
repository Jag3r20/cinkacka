<?php

use App\Enums\ExpenseStatus;
use App\Enums\InvoiceStatus;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;

new class extends Component
{
    private const MONTH_LABELS = ['Led', 'Úno', 'Bře', 'Dub', 'Kvě', 'Čvn', 'Čvc', 'Srp', 'Zář', 'Říj', 'Lis', 'Pro'];

    private const CHART_W = 760;
    private const CHART_H = 260;
    private const PAD_LEFT = 48;
    private const PAD_RIGHT = 10;
    private const PAD_TOP = 16;
    private const PAD_BOTTOM = 28;

    public int $year;

    public function mount(): void
    {
        $this->year = now()->year;
    }

    #[Computed]
    public function availableYears(): array
    {
        $invoiceYears = Auth::user()->invoices()->pluck('issue_date')->map(fn ($d) => $d->year);
        $expenseYears = Auth::user()->expenses()->pluck('issue_date')->map(fn ($d) => $d->year);

        return $invoiceYears->merge($expenseYears)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    #[Computed]
    public function monthly(): array
    {
        $income = Auth::user()->invoices()
            ->whereYear('issue_date', $this->year)
            ->where('status', '!=', InvoiceStatus::Cancelled)
            ->get(['issue_date', 'total'])
            ->groupBy(fn ($i) => $i->issue_date->month)
            ->map(fn ($group) => (float) $group->sum('total'));

        $expense = Auth::user()->expenses()
            ->whereYear('issue_date', $this->year)
            ->where('status', '!=', ExpenseStatus::Cancelled)
            ->get(['issue_date', 'total'])
            ->groupBy(fn ($e) => $e->issue_date->month)
            ->map(fn ($group) => (float) $group->sum('total'));

        $months = [];

        for ($m = 1; $m <= 12; $m++) {
            $months[] = [
                'month' => $m,
                'label' => self::MONTH_LABELS[$m - 1],
                'income' => round($income->get($m, 0), 2),
                'expense' => round($expense->get($m, 0), 2),
            ];
        }

        return $months;
    }

    #[Computed]
    public function totals(): array
    {
        $income = array_sum(array_column($this->monthly, 'income'));
        $expense = array_sum(array_column($this->monthly, 'expense'));

        return [
            'income' => $income,
            'expense' => $expense,
            'profit' => $income - $expense,
        ];
    }

    #[Computed]
    public function chart(): array
    {
        $months = $this->monthly;

        $maxValue = max(1, ...array_column($months, 'income'), ...array_column($months, 'expense'));
        $niceMax = $this->niceCeil($maxValue);

        $plotWidth = self::CHART_W - self::PAD_LEFT - self::PAD_RIGHT;
        $plotHeight = self::CHART_H - self::PAD_TOP - self::PAD_BOTTOM;
        $slotWidth = $plotWidth / 12;
        $barGap = 3;
        $sideInset = 8;
        $barWidth = max(4, ($slotWidth - ($sideInset * 2) - $barGap) / 2);

        $bars = [];

        foreach ($months as $i => $month) {
            $slotX = self::PAD_LEFT + $i * $slotWidth;
            $incomeHeight = ($month['income'] / $niceMax) * $plotHeight;
            $expenseHeight = ($month['expense'] / $niceMax) * $plotHeight;
            $baseline = self::PAD_TOP + $plotHeight;

            $bars[] = [
                'label' => $month['label'],
                'labelX' => $slotX + ($slotWidth / 2),
                'income' => [
                    'x' => $slotX + $sideInset,
                    'y' => $baseline - $incomeHeight,
                    'w' => $barWidth,
                    'h' => max(0, $incomeHeight),
                    'value' => $month['income'],
                ],
                'expense' => [
                    'x' => $slotX + $sideInset + $barWidth + $barGap,
                    'y' => $baseline - $expenseHeight,
                    'w' => $barWidth,
                    'h' => max(0, $expenseHeight),
                    'value' => $month['expense'],
                ],
            ];
        }

        return [
            'bars' => $bars,
            'width' => self::CHART_W,
            'height' => self::CHART_H,
            'padLeft' => self::PAD_LEFT,
            'padRight' => self::PAD_RIGHT,
            'baseline' => self::PAD_TOP + $plotHeight,
            'top' => self::PAD_TOP,
            'niceMax' => $niceMax,
            'labelY' => self::CHART_H - self::PAD_BOTTOM + 16,
        ];
    }

    private function niceCeil(float $value): float
    {
        if ($value <= 0) {
            return 1;
        }

        $magnitude = 10 ** floor(log10($value));
        $normalized = $value / $magnitude;

        $niceNormalized = match (true) {
            $normalized <= 1 => 1,
            $normalized <= 2 => 2,
            $normalized <= 5 => 5,
            default => 10,
        };

        return $niceNormalized * $magnitude;
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 0, ',', ' ');
    }
}; ?>

<div class="viz-root" style="--series-1:#2a78d6;--series-2:#eb6834;--grid:#E2E5F0;--text-muted:#656C8F;">
    <style>
        @media (prefers-color-scheme: dark) {
            .viz-root { --series-1:#3987e5; --series-2:#d95926; --grid:#2A3175; --text-muted:#9CA3C2; }
        }
    </style>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">{{ __('Rok v kostce') }}</p>
            <h3 class="section-title mt-2">{{ __('Příjmy a náklady') }}</h3>
        </div>

        <div class="flex flex-wrap items-center gap-5">
            <div class="flex items-center gap-4 text-sm font-medium text-gray-600 dark:text-gray-300">
                <span class="inline-flex items-center gap-2">
                    <span class="inline-block h-2.5 w-2.5 rounded-full" style="background-color: var(--series-1)"></span>
                    {{ __('Příjmy') }}
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="inline-block h-2.5 w-2.5 rounded-full" style="background-color: var(--series-2)"></span>
                    {{ __('Náklady') }}
                </span>
            </div>

            <select wire:model.live="year" class="field field-pill py-2 pe-10 ps-4 font-semibold" aria-label="{{ __('Rok') }}">
                @foreach ($this->availableYears as $y)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <svg viewBox="0 0 {{ $this->chart['width'] }} {{ $this->chart['height'] }}" class="w-full h-auto" role="img" font-family="Inter, ui-sans-serif, system-ui, sans-serif" aria-label="{{ __('Příjmy a náklady po měsících za rok :year', ['year' => $year]) }}">
        <line x1="{{ $this->chart['padLeft'] }}" y1="{{ $this->chart['top'] }}" x2="{{ $this->chart['width'] - $this->chart['padRight'] }}" y2="{{ $this->chart['top'] }}" stroke="var(--grid)" stroke-width="1" stroke-dasharray="3 4" />
        <text x="{{ $this->chart['padLeft'] - 8 }}" y="{{ $this->chart['top'] + 4 }}" text-anchor="end" font-size="10" fill="var(--text-muted)">{{ $this->formatMoney($this->chart['niceMax']) }}</text>

        <line x1="{{ $this->chart['padLeft'] }}" y1="{{ $this->chart['baseline'] }}" x2="{{ $this->chart['width'] - $this->chart['padRight'] }}" y2="{{ $this->chart['baseline'] }}" stroke="var(--grid)" stroke-width="1" />
        <text x="{{ $this->chart['padLeft'] - 8 }}" y="{{ $this->chart['baseline'] + 4 }}" text-anchor="end" font-size="10" fill="var(--text-muted)">0</text>

        @foreach ($this->chart['bars'] as $bar)
            <rect x="{{ $bar['income']['x'] }}" y="{{ $bar['income']['y'] }}" width="{{ $bar['income']['w'] }}" height="{{ $bar['income']['h'] }}" rx="2" fill="var(--series-1)">
                <title>{{ __('Příjmy') }} {{ $bar['label'] }}: {{ $this->formatMoney($bar['income']['value']) }} Kč</title>
            </rect>
            <rect x="{{ $bar['expense']['x'] }}" y="{{ $bar['expense']['y'] }}" width="{{ $bar['expense']['w'] }}" height="{{ $bar['expense']['h'] }}" rx="2" fill="var(--series-2)">
                <title>{{ __('Náklady') }} {{ $bar['label'] }}: {{ $this->formatMoney($bar['expense']['value']) }} Kč</title>
            </rect>
            <text x="{{ $bar['labelX'] }}" y="{{ $this->chart['labelY'] }}" text-anchor="middle" font-size="10" fill="var(--text-muted)">{{ $bar['label'] }}</text>
        @endforeach
    </svg>

    <div class="card-dark mt-8 grid grid-cols-1 gap-6 p-6 sm:grid-cols-3 sm:p-8">
        <div aria-hidden="true" class="ornament-dots pointer-events-none absolute -right-6 -top-6 h-40 w-40 text-white/15 [mask-image:radial-gradient(circle,black_30%,transparent_70%)]"></div>
        <div class="relative">
            <p class="text-[11px] font-semibold uppercase tracking-eyebrow text-brand-200">{{ __('Příjmy celkem') }}</p>
            <p class="mt-3 font-display text-3xl font-semibold tracking-tight tabular-nums text-white">{{ $this->formatMoney($this->totals['income']) }} Kč</p>
        </div>
        <div class="relative">
            <p class="text-[11px] font-semibold uppercase tracking-eyebrow text-brand-200">{{ __('Náklady celkem') }}</p>
            <p class="mt-3 font-display text-3xl font-semibold tracking-tight tabular-nums text-white">{{ $this->formatMoney($this->totals['expense']) }} Kč</p>
        </div>
        <div class="relative">
            <p class="text-[11px] font-semibold uppercase tracking-eyebrow text-brand-200">{{ __('Zisk') }}</p>
            <p class="mt-3 font-display text-3xl font-semibold tracking-tight tabular-nums {{ $this->totals['profit'] >= 0 ? 'text-emerald-300' : 'text-red-300' }}">{{ $this->formatMoney($this->totals['profit']) }} Kč</p>
        </div>
    </div>
</div>
