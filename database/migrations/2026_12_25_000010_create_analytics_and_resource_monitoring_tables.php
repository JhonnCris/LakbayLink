<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_token', 64)->unique();
            $table->string('visitor_hash', 64)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('device_category', 24)->default('unknown');
            $table->string('browser_category', 32)->default('unknown');
            $table->string('referrer_host', 120)->nullable();
            $table->boolean('is_returning')->default(false);
            $table->timestamp('started_at')->index();
            $table->timestamp('last_seen_at')->index();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analytics_session_id')->nullable()->constrained('analytics_sessions')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40)->index();
            $table->string('path', 255)->nullable()->index();
            $table->foreignId('destination_id')->nullable()->constrained('destinations')->nullOnDelete();
            $table->string('category_slug', 64)->nullable()->index();
            $table->string('location_slug', 64)->nullable()->index();
            $table->string('search_query', 160)->nullable();
            $table->unsignedInteger('result_count')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        Schema::create('analytics_daily_summaries', function (Blueprint $table) {
            $table->id();
            $table->date('summary_date')->unique();
            $table->unsignedInteger('page_views')->default(0);
            $table->unsignedInteger('unique_visitors')->default(0);
            $table->unsignedInteger('sessions')->default(0);
            $table->unsignedInteger('returning_visitors')->default(0);
            $table->unsignedInteger('registrations')->default(0);
            $table->unsignedInteger('active_users')->default(0);
            $table->unsignedInteger('destination_views')->default(0);
            $table->unsignedInteger('searches')->default(0);
            $table->unsignedInteger('zero_result_searches')->default(0);
            $table->unsignedInteger('recommendations')->default(0);
            $table->unsignedInteger('comparisons')->default(0);
            $table->unsignedInteger('saves')->default(0);
            $table->unsignedInteger('trips_created')->default(0);
            $table->timestamps();
        });

        Schema::create('resource_quota_configs', function (Blueprint $table) {
            $table->id();
            $table->string('service_key', 48)->unique();
            $table->string('service_name', 80);
            $table->string('plan_name', 80)->default('Free tier (provisional)');
            $table->unsignedInteger('monthly_cost_centavos')->default(0);
            $table->string('currency', 8)->default('PHP');
            $table->decimal('monthly_allowance', 14, 2)->nullable();
            $table->decimal('daily_allowance', 14, 2)->nullable();
            $table->decimal('storage_allowance_mb', 14, 2)->nullable();
            $table->string('measurement_unit', 32)->default('units');
            $table->string('reset_period', 32)->default('monthly');
            $table->unsignedTinyInteger('warn_approaching_pct')->default(70);
            $table->unsignedTinyInteger('warn_high_pct')->default(85);
            $table->unsignedTinyInteger('warn_critical_pct')->default(95);
            $table->string('official_url', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('resource_usage_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('service_key', 48)->index();
            $table->string('metric_key', 64)->index();
            $table->string('metric_label', 120);
            $table->decimal('used_value', 14, 2)->nullable();
            $table->decimal('allowance_value', 14, 2)->nullable();
            $table->string('unit', 24)->default('units');
            $table->decimal('utilization_pct', 6, 2)->nullable();
            $table->string('measurement_type', 24)->default('unavailable');
            $table->string('source_label', 120);
            $table->string('warning_level', 20)->default('unavailable');
            $table->text('recommendation')->nullable();
            $table->timestamp('captured_at')->index();
            $table->timestamps();
        });

        Schema::create('resource_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('service_key', 48)->index();
            $table->string('status', 20);
            $table->string('message', 500)->nullable();
            $table->timestamp('synced_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_sync_logs');
        Schema::dropIfExists('resource_usage_snapshots');
        Schema::dropIfExists('resource_quota_configs');
        Schema::dropIfExists('analytics_daily_summaries');
        Schema::dropIfExists('analytics_events');
        Schema::dropIfExists('analytics_sessions');
    }
};
