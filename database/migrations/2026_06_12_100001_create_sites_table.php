<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A connected property. `id` doubles as the `site_id` used to scope rows in the
 * ClickHouse `search_analytics` table. `gsc_property` is the Search Console
 * property string (e.g. "sc-domain:example.com" or "https://example.com/").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('gsc_property');
            $table->string('ga4_property_id')->nullable(); // reserved for the GA4 connector
            $table->foreignId('google_account_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
