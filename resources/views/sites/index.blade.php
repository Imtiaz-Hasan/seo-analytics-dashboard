<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 dark:text-white tracking-tight">Sites</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Search Console properties you're tracking.</p>
            </div>
            @unless ($demoMode)
                <a href="{{ route('google.connect') }}" class="btn-primary">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 11v2h5.51c-.26 1.57-1.67 4.6-5.51 4.6-3.31 0-6-2.74-6-6.1s2.69-6.1 6-6.1c1.88 0 3.14.8 3.86 1.48l2.63-2.53C17.1 2.99 14.76 2 12 2 6.48 2 2 6.48 2 12s4.48 10 10 10c5.77 0 9.6-4.06 9.6-9.77 0-.66-.07-1.16-.16-1.66H12z"/></svg>
                    Connect Google account
                </a>
            @endunless
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if ($demoMode)
                <div class="card border-amber-200/60 dark:border-amber-500/20 p-4 text-sm text-amber-800 dark:text-amber-300 flex items-start gap-3">
                    <span class="text-lg leading-none">✨</span>
                    <p>Demo mode is on - connecting real Google accounts is disabled. Set <code class="font-mono bg-amber-100 dark:bg-amber-500/10 px-1 rounded">DEMO_MODE=false</code> in <code class="font-mono">.env</code> to connect live data.</p>
                </div>
            @endif

            <div class="card overflow-hidden animate-rise">
                @forelse ($sites as $site)
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-white/5 last:border-0 flex items-center justify-between gap-4 hover:bg-gray-50/70 dark:hover:bg-white/5 transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="grid place-items-center h-10 w-10 rounded-xl bg-gradient-to-br from-indigo-500/15 to-violet-500/15 text-indigo-600 dark:text-indigo-400 shrink-0">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3a15 15 0 010 18M12 3a15 15 0 000 18M3 12a9 9 0 1018 0 9 9 0 00-18 0z"/></svg>
                            </span>
                            <div class="min-w-0">
                                <div class="font-semibold text-gray-900 dark:text-white truncate">{{ $site->name }}</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400 truncate">
                                    <span class="font-mono text-xs">{{ $site->gsc_property }}</span>
                                    @php($run = $site->syncRuns->first())
                                    @if ($run && $run->status === 'failed')
                                        · <span class="text-rose-600 dark:text-rose-400 font-medium">last sync failed</span>
                                    @elseif ($site->last_synced_at)
                                        · synced {{ $site->last_synced_at->diffForHumans() }}
                                    @else
                                        · never synced
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('dashboard', ['site' => $site->id]) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-500/10">View</a>
                            @unless ($demoMode)
                                <form method="POST" action="{{ route('sites.sync', $site) }}">
                                    @csrf
                                    <button class="rounded-lg px-3 py-1.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5">Sync now</button>
                                </form>
                                <form method="POST" action="{{ route('sites.destroy', $site) }}" onsubmit="return confirm('Remove this site?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg px-3 py-1.5 text-sm font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10">Remove</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-16 text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400">No sites connected yet.</p>
                        @unless ($demoMode)
                            <a href="{{ route('google.connect') }}" class="btn-primary mt-5">Connect your first site</a>
                        @endunless
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
