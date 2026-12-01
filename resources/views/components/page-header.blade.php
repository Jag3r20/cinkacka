@props(['eyebrow' => null])

<div class="flex flex-wrap items-end justify-between gap-6">
    <div>
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="page-title mt-3">{{ $slot }}</h1>
        <span class="accent-rule mt-5"></span>
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>
    @endisset
</div>
