@props([
    'series' => [],
    'format' => 'number',
    'color' => 'blue',
    'height' => 150,
])

@php
    $values = array_map(fn (array $row): float => (float) ($row['value'] ?? 0), $series);
    $max = max(0.001, max($values ?: [0]));
    $barColor = match ($color) {
        'green' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'violet' => 'bg-violet-500',
        default => 'bg-sky-500',
    };
    $formatValue = function (int|float $value) use ($format): string {
        return match ($format) {
            'money' => \App\Support\Money::fromCentimes((int) $value)->format(),
            'quantity' => \App\Support\Quantity::format((float) $value),
            'percent' => number_format((float) $value, 1, ',', ' ').' %',
            default => number_format((float) $value, 0, ',', ' '),
        };
    };
@endphp

@if (count($series) === 0)
    <flux:text>{{ __('reports.no_chart_data') }}</flux:text>
@else
    <div class="flex items-end gap-2 overflow-x-auto pb-1" style="min-height: {{ $height + 44 }}px">
        @foreach ($series as $row)
            @php
                $value = (float) ($row['value'] ?? 0);
                $barHeight = max(2, (int) round($value / $max * $height));
            @endphp

            <div class="flex min-w-10 flex-1 flex-col items-center justify-end gap-1" wire:key="bar-{{ $loop->index }}-{{ $row['label'] ?? '' }}">
                <span class="whitespace-nowrap text-[10px] font-medium text-zinc-600 dark:text-zinc-300">{{ $formatValue($value) }}</span>
                <div class="{{ $barColor }} w-full max-w-12 rounded-t" style="height: {{ $barHeight }}px"></div>
                <span class="w-full truncate text-center text-[10px] text-zinc-500 dark:text-zinc-400">{{ $row['label'] ?? '' }}</span>
            </div>
        @endforeach
    </div>
@endif