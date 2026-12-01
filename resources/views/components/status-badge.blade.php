@props(['tone' => 'draft'])

@php
$tones = [
    'draft' => 'badge-draft',
    'sent' => 'badge-sent',
    'unpaid' => 'badge-sent',
    'paid' => 'badge-paid',
    'overdue' => 'badge-overdue',
    'cancelled' => 'badge-cancelled',
];
@endphp

<span {{ $attributes->merge(['class' => 'badge '.($tones[$tone] ?? 'badge-draft')]) }}>{{ $slot }}</span>
