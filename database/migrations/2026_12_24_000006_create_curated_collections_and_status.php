<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curated_collections', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 140);
            $table->string('kicker', 80)->nullable();
            $table->string('summary', 255)->nullable();
            $table->string('placement', 32)->default('experience'); // inspiration_lead, inspiration_side, experience
            $table->string('cover_image_path', 500)->nullable();
            $table->string('cover_alt_text', 255)->nullable();
            $table->boolean('is_illustrative_media')->default(true);
            $table->string('target_query', 255)->nullable();
            $table->string('target_category_slug', 80)->nullable();
            $table->string('target_area_slug', 80)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'placement', 'sort_order']);
        });

        Schema::create('curated_collection_destination', function (Blueprint $table) {
            $table->foreignId('curated_collection_id')->constrained('curated_collections')->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->primary(['curated_collection_id', 'destination_id']);
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->string('operating_status', 32)->default('open')->after('verification_status'); // open, temporarily_closed, seasonal, permanently_closed
            $table->json('category_attributes')->nullable()->after('policies');
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn(['operating_status', 'category_attributes']);
        });
        Schema::dropIfExists('curated_collection_destination');
        Schema::dropIfExists('curated_collections');
    }
};
