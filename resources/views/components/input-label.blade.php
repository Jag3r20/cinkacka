@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-[13px] font-semibold text-ink dark:text-gray-200']) }}>
    {{ $value ?? $slot }}
</label>
