@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center rounded-full px-4 py-2 text-sm font-semibold leading-5 bg-lavender text-ink dark:bg-night-raised dark:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition duration-150 ease-in-out'
            : 'inline-flex items-center rounded-full px-4 py-2 text-sm font-medium leading-5 text-gray-600 hover:text-ink hover:bg-lavender/70 dark:text-gray-400 dark:hover:text-white dark:hover:bg-night-raised/60 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
