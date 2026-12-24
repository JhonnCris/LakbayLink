<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_destinations', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->timestamp('saved_at')->useCurrent();
            $table->primary(['user_id', 'destination_id']);
        });

        Schema::create('user_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->string('visibility', 24)->default('private'); // private, shared
            $table->timestamps();
        });

        Schema::create('collection_items', function (Blueprint $table) {
            $table->foreignId('collection_id')->constrained('user_collections')->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('added_at')->useCurrent();
            $table->primary(['collection_id', 'destination_id']);
        });

        Schema::create('itineraries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 160);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget_limit_php', 12, 2)->nullable();
            $table->string('visibility', 24)->default('private'); // private, link_only
            $table->string('share_token', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('itinerary_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_id')->constrained('itineraries')->cascadeOnDelete();
            $table->unsignedSmallInteger('day_number');
            $table->string('title', 120)->nullable();
            $table->date('date')->nullable();
            $table->unique(['itinerary_id', 'day_number']);
        });

        Schema::create('itinerary_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('itinerary_day_id')->constrained('itinerary_days')->cascadeOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained('destinations')->nullOnDelete();
            $table->string('title', 160);
            $table->time('start_time')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->decimal('estimated_cost_php', 10, 2)->default(0);
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['itinerary_day_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itinerary_activities');
        Schema::dropIfExists('itinerary_days');
        Schema::dropIfExists('itineraries');
        Schema::dropIfExists('collection_items');
        Schema::dropIfExists('user_collections');
        Schema::dropIfExists('saved_destinations');
    }
};
