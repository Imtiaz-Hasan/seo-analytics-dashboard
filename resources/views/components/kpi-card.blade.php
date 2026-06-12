@props([
    'label',
    'value',
    'delta' => null,
    'lowerIsBetter' => false,
    'icon' => 'chart',
    'accent' => 'indigo',
])

@php
    // A positive delta is "good" unless lowerIsBetter (e.g. average position).
    $good = $delta === null ? null : ($lowerIsBetter ? $delta < 0 : $delta > 0);

    $accents = [
        'indigo'  => 'from-indigo-500 to-violet-500',
        'sky'     => 'from-sky-500 to-cyan-500',
        'emerald' => 'from-emerald-500 to-teal-500',
        'amber'   => 'from-amber-500 to-orange-500',
    ];
    $gradient = $accents[$accent] ?? $accents['indigo'];

    $icons = [
        'cursor'      => 'M3 3l7.07 16.97 2.51-7.39 7.39-2.51L3 3z',
        'eye'         => 'M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7zm0 11a4 4 0 110-8 4 4 0 010 8z',
        'percent'     => 'M19 5L5 19M9 7a2 2 0 11-4 0 2 2 0 014 0zm10 10a2 2 0 11-4 0 2 2 0 014 0z',
        'target'      => 'M12 2a10 10 0 100 20 10 10 0 000-20zm0 4a6 6 0 100 12 6 6 0 000-12zm0 4a2 2 0 100 4 2 2 0 000-4z',
        'chart'       => 'M4 4v16h16M8 13v4M13 9v8M18 5v12',
    ];
    $iconPath = $icons[$icon] ?? $icons['chart'];
@endphp

<div class="card hover-lift p-5 animate-rise relative overflow-hidden">
    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $gradient }}"></div>
    <div class="flex items-start justify-between">
        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $label }}</div>
        <span class="grid place-items-center h-9 w-9 rounded-xl bg-gradient-to-br {{ $gradient }} text-white shadow-sm">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $iconPath }}"/></svg>
        </span>
    </div>
    <div class="mt-3 flex items-end gap-2">
        <span class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $value }}</span>
    </div>
    <div class="mt-2">
        @if ($delta !== null)
            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold
                {{ $good ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400' }}">
                @if ($delta > 0) ▲ @elseif ($delta < 0) ▼ @endif {{ abs($delta) }}%
            </span>
            <span class="text-xs text-gray-400 ms-1">vs prev. period</span>
        @else
            <span class="text-xs text-gray-400">No prior data</span>
        @endif
    </div>
</div>
