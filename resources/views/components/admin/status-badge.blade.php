@props([
    'status' => 'default',
])

@php
    $normalized = strtolower((string) $status);
    $classes = match ($normalized) {
        'paid', 'active', 'completed', 'resolved', 'enabled', 'live' => 'bg-[#EEF6F1] text-[#2F6849] border-[#CFE5D8]',
        'pending', 'in_progress', 'review', 'sandbox' => 'bg-[#FBF5E8] text-[#8C6D36] border-[#E6D4AE]',
        'failed', 'rejected', 'cancelled', 'open', 'overdue' => 'bg-[#FAF0EE] text-[#A86B64] border-[#E5C5C1]',
        default => 'bg-[#F7F3EA] text-[#82776A] border-[#EAE2D5]',
    };
@endphp

<span {{ $attributes->merge([
    'class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-medium whitespace-nowrap {$classes}"
]) }}>
    {{ $slot->isNotEmpty() ? $slot : ucfirst(str_replace('_', ' ', (string) $status)) }}
</span>
