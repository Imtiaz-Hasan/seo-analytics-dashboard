<?php

namespace App\Http\Controllers\Google;

use App\Http\Controllers\Controller;
use App\Jobs\SyncSearchConsole;
use App\Models\GoogleAccount;
use App\Models\Site;
use App\Services\Google\GoogleOAuth;
use App\Services\Google\SearchConsoleClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoogleConnectController extends Controller
{
    public function __construct(private GoogleOAuth $oauth)
    {
        abort_if(config('seo.demo_mode'), 403, 'Google connection is disabled in demo mode.');
    }

    /** Kick off the OAuth flow. */
    public function connect(): RedirectResponse
    {
        abort_unless(config('services.google.client_id'), 500,
            'Set GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET in your .env first.');

        return redirect()->away($this->oauth->authUrl());
    }

    /** OAuth callback - store the account, then show its properties. */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('sites.index')->with('status', 'Google connection cancelled.');
        }

        $this->oauth->completeConnection($request->query('code'));

        return redirect()->route('google.properties');
    }

    /** List Search Console properties available to the connected account. */
    public function properties(): View
    {
        $account = GoogleAccount::latest()->firstOrFail();
        $gsc = new SearchConsoleClient($this->oauth->clientForAccount($account));

        $existing = Site::pluck('gsc_property')->all();

        return view('google.properties', [
            'account' => $account,
            'properties' => $gsc->listProperties(),
            'existing' => $existing,
        ]);
    }

    /** Add the selected properties as sites and trigger an initial sync. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'properties' => ['required', 'array', 'min:1'],
            'properties.*' => ['string'],
        ]);

        $account = GoogleAccount::latest()->firstOrFail();

        foreach ($validated['properties'] as $property) {
            $site = Site::firstOrCreate(
                ['gsc_property' => $property],
                ['name' => $this->prettyName($property), 'google_account_id' => $account->id],
            );

            SyncSearchConsole::dispatch($site);
        }

        return redirect()->route('sites.index')
            ->with('status', 'Added '.count($validated['properties']).' site(s). Initial sync queued.');
    }

    private function prettyName(string $property): string
    {
        return str($property)
            ->replaceFirst('sc-domain:', '')
            ->replaceFirst('https://', '')
            ->replaceFirst('http://', '')
            ->rtrim('/')
            ->value();
    }
}
