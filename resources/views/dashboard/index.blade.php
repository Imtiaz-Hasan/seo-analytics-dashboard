<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-bold text-2xl text-gray-900 dark:text-white tracking-tight">{{ $site->name }}</h2>
                    @if (config('seo.demo_mode'))
                        <span class="rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400 px-2 py-0.5 text-xs font-semibold">DEMO</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ $range->label() }} · vs previous {{ $range->days() }} days
                </p>
            </div>

            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="site" onchange="this.form.submit()" class="input !rounded-xl text-sm py-2 pe-9">
                    @foreach ($sites as $s)
                        <option value="{{ $s->id }}" @selected($s->id === $site->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
                <select name="preset" onchange="this.form.submit()" class="input !rounded-xl text-sm py-2 pe-9">
                    <option value="28d" @selected($preset==='28d')>Last 28 days</option>
                    <option value="90d" @selected($preset==='90d')>Last 3 months</option>
                    <option value="180d" @selected($preset==='180d')>Last 6 months</option>
                    <option value="365d" @selected($preset==='365d')>Last 12 months</option>
                </select>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- KPI cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <x-kpi-card label="Clicks" icon="cursor" accent="indigo" :value="number_format($kpis['clicks'])" :delta="$deltas['clicks']" />
                <x-kpi-card label="Impressions" icon="eye" accent="sky" :value="number_format($kpis['impressions'])" :delta="$deltas['impressions']" />
                <x-kpi-card label="Average CTR" icon="percent" accent="emerald" :value="round($kpis['ctr'] * 100, 2).'%'" :delta="$deltas['ctr']" />
                <x-kpi-card label="Average position" icon="target" accent="amber" :value="number_format($kpis['position'], 1)" :delta="$deltas['position']" :lowerIsBetter="true" />
            </div>

            {{-- Time series chart --}}
            <div class="card p-5 animate-rise" x-data="seoChart(@js($series))">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-white">Performance over time</h3>
                        <p class="text-xs text-gray-400" x-text="metricMeta().label + ' · daily'"></p>
                    </div>
                    <div class="inline-flex rounded-xl bg-gray-100 dark:bg-white/5 p-1">
                        <template x-for="m in metrics" :key="m.key">
                            <button type="button" @click="select(m.key)"
                                    :class="metric === m.key ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200'"
                                    class="px-3 py-1.5 rounded-lg text-sm font-medium transition" x-text="m.label"></button>
                        </template>
                    </div>
                </div>
                <div class="relative h-72 sm:h-80">
                    <canvas x-ref="canvas"></canvas>
                </div>
            </div>

            {{-- Top queries & pages --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <x-data-table title="Top queries" :rows="$topQueries" label="Query" type="query" />
                <x-data-table title="Top pages" :rows="$topPages" label="Page" type="page" />
            </div>

            {{-- Countries --}}
            <x-data-table title="Top countries" :rows="$countries" label="Country" type="country" />
        </div>
    </div>

    <script>
        function seoChart(series) {
            const palette = {
                clicks:      { label: 'Clicks',       color: '#6366f1' },
                impressions: { label: 'Impressions',  color: '#0ea5e9' },
                ctr:         { label: 'CTR %',         color: '#10b981' },
                position:    { label: 'Avg position',  color: '#f59e0b' },
            };
            return {
                metric: 'clicks',
                chart: null,
                metrics: Object.entries(palette).map(([key, m]) => ({ key, label: m.label })),
                metricMeta() { return palette[this.metric]; },
                valuesFor(key) {
                    return series.map(r => key === 'ctr' ? +(r.ctr * 100).toFixed(2) : r[key]);
                },
                gradient(color) {
                    const ctx = this.$refs.canvas.getContext('2d');
                    const g = ctx.createLinearGradient(0, 0, 0, this.$refs.canvas.height || 300);
                    g.addColorStop(0, color + '55');
                    g.addColorStop(1, color + '05');
                    return g;
                },
                dataset(key) {
                    const m = palette[key];
                    return {
                        label: m.label,
                        data: this.valuesFor(key),
                        borderColor: m.color,
                        backgroundColor: this.gradient(m.color),
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointHoverBackgroundColor: m.color,
                        pointHoverBorderColor: '#fff',
                        pointHoverBorderWidth: 2,
                    };
                },
                init() {
                    const dark = document.documentElement.classList.contains('dark');
                    const grid = dark ? 'rgba(255,255,255,0.06)' : 'rgba(15,23,42,0.06)';
                    const ticks = dark ? '#94a3b8' : '#64748b';
                    this.chart = new window.Chart(this.$refs.canvas, {
                        type: 'line',
                        data: { labels: series.map(r => r.date), datasets: [this.dataset('clicks')] },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: dark ? '#1e293b' : '#0f172a',
                                    padding: 12, cornerRadius: 10, displayColors: false,
                                    titleColor: '#e2e8f0', bodyColor: '#fff', bodyFont: { weight: '600' },
                                },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { color: ticks, maxTicksLimit: 12, maxRotation: 0, autoSkip: true } },
                                y: { grid: { color: grid }, border: { display: false }, ticks: { color: ticks, maxTicksLimit: 6, precision: 0 }, beginAtZero: true },
                            },
                        },
                    });
                },
                select(key) {
                    this.metric = key;
                    this.chart.data.datasets[0] = this.dataset(key);
                    this.chart.options.scales.y.reverse = (key === 'position');
                    this.chart.options.scales.y.beginAtZero = (key !== 'position');
                    this.chart.update();
                },
            };
        }
    </script>
</x-app-layout>
