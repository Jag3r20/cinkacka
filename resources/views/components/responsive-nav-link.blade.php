@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full rounded-xl px-4 py-2.5 text-start text-base font-semibold text-ink bg-lavender dark:text-white dark:bg-night-raised focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition duration-150 ease-in-out'
            : 'block w-full rounded-xl px-4 py-2.5 text-start text-base font-medium text-gray-600 hover:text-ink hover:bg-lavender/70 dark:text-gray-400 dark:hover:text-white dark:hover:bg-night-raised/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
