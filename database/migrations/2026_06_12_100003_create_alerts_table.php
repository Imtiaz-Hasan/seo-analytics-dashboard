<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A simple alert rule: notify when a metric drops/rises by more than
 * threshold_pct comparing the last `window_days` to the preceding window.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('metric')->default('clicks');      // clicks|impressions|ctr|position
            $table->string('direction')->default('drop');     // drop|rise
            $table->unsignedInteger('threshold_pct')->default(20);
            $table->unsignedInteger('window_days')->default(7);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
