@props([
    'labels' => [],
    'series' => [],
    'format' => 'number',
    'height' => 150,
])

@php
    $allValues = collect($series)->flatMap(fn (array $set): array => array_map('floatval', $set['values'] ?? []))->all();
    $max = max(0.001, max($allValues ?: [0]));
    $formatValue = function (int|float $value) use ($format): string {
        return match ($format) {
            'money' => \App\Support\Money::fromCentimes((int) $value)->format(),
            'quantity' => \App\Support\Quantity::format((float) $value),
            'percent' => number_format((float) $value, 1, ',', ' ').' %',
            default => number_format((float) $value, 0, ',', ' '),
        };
    };
    $colors = [
        'blue' => 'bg-sky-500',
        'green' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'violet' => 'bg-violet-500',
        'zinc' => 'bg-zinc-400',
    ];
@endphp

@if (count($labels) === 0 || count($series) === 0)
    <flux:text>{{ __('reports.no_chart_data') }}</flux:text>
@else
    <div class="space-y-3">
        <div class="flex flex-wrap gap-4">
            @foreach ($series as $set)
                <span class="inline-flex items-center gap-1.5 text-xs text-zinc-600 dark:text-zinc-300">
                    <span class="size-2.5 rounded-full {{ $colors[$set['color'] ?? 'blue'] ?? $colors['blue'] }}"></span>
                    {{ $set['label'] ?? '' }}
                </span>
            @endforeach
        </div>

        <div class="flex items-end gap-4 overflow-x-auto pb-1" style="min-height: {{ $height + 56 }}px">
            @foreach ($labels as $index => $label)
                <div class="flex min-w-14 flex-1 flex-col items-center justify-end gap-1" wire:key="group-{{ $index }}-{{ $label }}">
                    <div class="flex w-full items-end justify-center gap-0.5" style="height: {{ $height }}px">
                        @foreach ($series as $set)
                            @php
                                $value = (float) (($set['values'][$index] ?? 0));
                                $barHeight = max(1, (int) round($value / $max * $height));
                            @endphp

                            <div
                                class="{{ $colors[$set['color'] ?? 'blue'] ?? $colors['blue'] }} w-3 rounded-t"
                                style="height: {{ $barHeight }}px"
                                title="{{ ($set['label'] ?? '').' : '.$formatValue($value) }}"
                            ></div>
                        @endforeach
                    </div>

                    <span class="w-full truncate text-center text-[10px] text-zinc-500 dark:text-zinc-400">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif