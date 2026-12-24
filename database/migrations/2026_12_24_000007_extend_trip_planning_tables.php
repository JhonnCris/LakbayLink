<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('itineraries', function (Blueprint $table) {
            $table->string('destination_area', 120)->nullable()->after('title');
            $table->unsignedSmallInteger('travelers_count')->nullable()->after('end_date');
            $table->unsignedSmallInteger('nights_count')->nullable()->after('travelers_count');
            $table->text('notes')->nullable()->after('budget_limit_php');
            $table->boolean('is_archived')->default(false)->after('visibility');
            $table->boolean('share_include_budget')->default(false)->after('share_token');
            $table->boolean('share_include_notes')->default(false)->after('share_include_budget');
            $table->timestamp('share_revoked_at')->nullable()->after('share_include_notes');
        });

        Schema::table('itinerary_activities', function (Blueprint $table) {
            $table->string('location_text', 160)->nullable()->after('title');
            $table->string('expense_category', 48)->default('activity')->after('duration_minutes');
            $table->string('price_unit', 48)->nullable()->after('expense_category');
            $table->unsignedSmallInteger('unit_quantity')->default(1)->after('price_unit');
            $table->unsignedSmallInteger('rooms_count')->nullable()->after('unit_quantity');
            $table->bigInteger('estimated_min_centavos')->nullable()->after('estimated_cost_php');
            $table->bigInteger('estimated_max_centavos')->nullable()->after('estimated_min_centavos');
            $table->string('cost_source', 32)->default('unknown')->after('estimated_max_centavos'); // destination_verified, destination_estimated, user_override, custom, unknown
            $table->boolean('is_manual_override')->default(false)->after('cost_source');
            $table->boolean('is_custom')->default(false)->after('is_manual_override');
            $table->boolean('is_unscheduled')->default(false)->after('is_custom');
            $table->timestamp('price_snapshot_at')->nullable()->after('is_unscheduled');
        });
    }

    public function down(): void
    {
        Schema::table('itinerary_activities', function (Blueprint $table) {
            $table->dropColumn([
                'location_text', 'expense_category', 'price_unit', 'unit_quantity', 'rooms_count',
                'estimated_min_centavos', 'estimated_max_centavos', 'cost_source',
                'is_manual_override', 'is_custom', 'is_unscheduled', 'price_snapshot_at',
            ]);
        });

        Schema::table('itineraries', function (Blueprint $table) {
            $table->dropColumn([
                'destination_area', 'travelers_count', 'nights_count', 'notes',
                'is_archived', 'share_include_budget', 'share_include_notes', 'share_revoked_at',
            ]);
        });
    }
};
