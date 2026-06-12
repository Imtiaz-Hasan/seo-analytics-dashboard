<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoogleAccount extends Model
{
    protected $fillable = [
        'email', 'access_token', 'refresh_token', 'token_expires_at', 'scopes',
    ];

    protected $casts = [
        // Tokens are encrypted at rest so a leaked DB dump can't be replayed.
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'token_expires_at' => 'datetime',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function tokenHasExpired(): bool
    {
        return $this->token_expires_at !== null && $this->token_expires_at->isPast();
    }
}
