@props(['title', 'rows', 'label', 'type' => 'text', 'icon' => null])

@php
    $maxClicks = collect($rows)->max('clicks') ?: 1;

    // Minimal ISO3 -> flag emoji map for the common Search Console country codes.
    $flags = [
        'usa' => '🇺🇸', 'gbr' => '🇬🇧', 'ind' => '🇮🇳', 'can' => '🇨🇦', 'aus' => '🇦🇺',
        'deu' => '🇩🇪', 'fra' => '🇫🇷', 'esp' => '🇪🇸', 'ita' => '🇮🇹', 'bra' => '🇧🇷',
        'jpn' => '🇯🇵', 'nld' => '🇳🇱', 'mex' => '🇲🇽', 'rus' => '🇷🇺', 'chn' => '🇨🇳',
    ];
@endphp

<div class="card overflow-hidden animate-rise">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-white/5 flex items-center justify-between">
        <h3 class="font-semibold text-gray-900 dark:text-white">{{ $title }}</h3>
        <span class="text-xs font-medium text-gray-400">{{ count($rows) }} rows</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="text-gray-400 dark:text-gray-500">
                <tr class="text-xs uppercase tracking-wide">
                    <th class="text-left font-semibold px-5 py-2.5 w-8">#</th>
                    <th class="text-left font-semibold px-2 py-2.5">{{ $label }}</th>
                    <th class="text-right font-semibold px-3 py-2.5">Clicks</th>
                    <th class="text-right font-semibold px-3 py-2.5 hidden sm:table-cell">Impr.</th>
                    <th class="text-right font-semibold px-3 py-2.5">CTR</th>
                    <th class="text-right font-semibold px-5 py-2.5">Pos.</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($rows as $i => $row)
                    <tr class="group hover:bg-gray-50/80 dark:hover:bg-white/5 transition">
                        <td class="px-5 py-2.5 text-gray-400 tabular-nums">{{ $i + 1 }}</td>
                        <td class="px-2 py-2.5 max-w-[16rem] md:max-w-xs">
                            @if ($type === 'country')
                                <span class="inline-flex items-center gap-2">
                                    <span class="text-base leading-none">{{ $flags[strtolower($row['label'])] ?? '🌐' }}</span>
                                    <span class="text-gray-800 dark:text-gray-200 uppercase">{{ $row['label'] ?: '-' }}</span>
                                </span>
                            @elseif ($type === 'page')
                                <span class="block truncate text-gray-700 dark:text-gray-300 font-mono text-xs" title="{{ $row['label'] }}">
                                    {{ \Illuminate\Support\Str::after($row['label'] ?: '/', '://') ?: ($row['label'] ?: '-') }}
                                </span>
                            @else
                                <span class="block truncate text-gray-800 dark:text-gray-200" title="{{ $row['label'] }}">{{ $row['label'] ?: '-' }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <span class="hidden md:block h-1.5 rounded-full bg-indigo-500/70 dark:bg-indigo-400/70"
                                      style="width: {{ max(6, round(($row['clicks'] / $maxClicks) * 64)) }}px"></span>
                                <span class="tabular-nums font-medium text-gray-900 dark:text-gray-100">{{ number_format($row['clicks']) }}</span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-right tabular-nums text-gray-500 dark:text-gray-400 hidden sm:table-cell">{{ number_format($row['impressions']) }}</td>
                        <td class="px-3 py-2.5 text-right">
                            <span class="tabular-nums text-gray-600 dark:text-gray-300">{{ number_format($row['ctr'] * 100, 1) }}%</span>
                        </td>
                        <td class="px-5 py-2.5 text-right tabular-nums">
                            <span class="inline-block rounded-md px-1.5 py-0.5 text-xs font-medium
                                {{ $row['position'] <= 3 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : ($row['position'] <= 10 ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400' : 'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400') }}">
                                {{ number_format($row['position'], 1) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">No data for this range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
