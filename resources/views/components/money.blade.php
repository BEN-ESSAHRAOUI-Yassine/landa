@props([
    'centimes' => null,
    'withCurrency' => true,
])

@if (is_null($centimes))
    <span {{ $attributes->class('text-zinc-500 dark:text-zinc-400') }}>
        {{ \App\Support\Money::formatCentimes(null) }}
    </span>
@else
    <span {{ $attributes }}>{{ \App\Support\Money::fromCentimes((int) $centimes)->format($withCurrency) }}</span>
@endif
