<?php

namespace App\Http\Controllers;

use App\Jobs\SyncSearchConsole;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function index(): View
    {
        return view('sites.index', [
            'sites' => Site::with(['googleAccount', 'syncRuns' => fn ($q) => $q->latest()->limit(1)])
                ->orderBy('name')
                ->get(),
            'demoMode' => config('seo.demo_mode'),
        ]);
    }

    public function sync(Site $site): RedirectResponse
    {
        abort_if(config('seo.demo_mode'), 403, 'Syncing is disabled in demo mode.');
        abort_unless($site->google_account_id, 422, 'Connect a Google account first.');

        SyncSearchConsole::dispatch($site);

        return back()->with('status', "Sync queued for {$site->name}.");
    }

    public function destroy(Site $site): RedirectResponse
    {
        abort_if(config('seo.demo_mode'), 403, 'Disabled in demo mode.');

        $site->delete();

        return back()->with('status', 'Site removed.');
    }
}
