<?php

namespace App\Services\Google;

use App\Models\GoogleAccount;
use Google\Client as GoogleClient;
use Google\Service\SearchConsole;
use Google\Service\Oauth2;

/**
 * Owns the Google OAuth dance and produces authenticated Google\Client instances
 * with fresh access tokens. Scopes cover Search Console (read-only) now and GA4
 * (read-only) for the future connector, so users only authorise once.
 */
class GoogleOAuth
{
    public const SCOPES = [
        SearchConsole::WEBMASTERS_READONLY,           // Search Console
        'https://www.googleapis.com/auth/analytics.readonly', // reserved for GA4
        'openid',
        'email',
    ];

    public function baseClient(): GoogleClient
    {
        $client = new GoogleClient();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));
        $client->setScopes(self::SCOPES);
        $client->setAccessType('offline');      // request a refresh token
        $client->setPrompt('consent');          // ensure refresh token is returned
        $client->setIncludeGrantedScopes(true);

        return $client;
    }

    public function authUrl(): string
    {
        return $this->baseClient()->createAuthUrl();
    }

    /** Exchange an auth code for tokens and persist the connected account. */
    public function completeConnection(string $code): GoogleAccount
    {
        $client = $this->baseClient();
        $token = $client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new \RuntimeException('Google OAuth failed: '.$token['error']);
        }

        $client->setAccessToken($token);
        $email = (new Oauth2($client))->userinfo->get()->email;

        return GoogleAccount::updateOrCreate(
            ['email' => $email],
            [
                'access_token' => $token['access_token'],
                'refresh_token' => $token['refresh_token'] ?? GoogleAccount::where('email', $email)->value('refresh_token'),
                'token_expires_at' => now()->addSeconds($token['expires_in'] ?? 3600),
                'scopes' => implode(' ', self::SCOPES),
            ],
        );
    }

    /**
     * Return a Google\Client authenticated as the given account, refreshing the
     * access token (and persisting it) when it has expired.
     */
    public function clientForAccount(GoogleAccount $account): GoogleClient
    {
        $client = $this->baseClient();
        $client->setAccessToken([
            'access_token' => $account->access_token,
            'refresh_token' => $account->refresh_token,
            'expires_in' => 3600,
            'created' => $account->updated_at?->timestamp ?? time(),
        ]);

        if ($account->tokenHasExpired() || $client->isAccessTokenExpired()) {
            $new = $client->fetchAccessTokenWithRefreshToken($account->refresh_token);

            if (! isset($new['error'])) {
                $account->update([
                    'access_token' => $new['access_token'],
                    'token_expires_at' => now()->addSeconds($new['expires_in'] ?? 3600),
                ]);
                $client->setAccessToken($new);
            }
        }

        return $client;
    }
}
