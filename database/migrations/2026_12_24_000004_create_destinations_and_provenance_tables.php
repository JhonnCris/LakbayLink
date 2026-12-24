<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('primary_category_id')->constrained('destination_categories')->restrictOnDelete();
            $table->string('official_name', 180);
            $table->string('slug', 200)->unique();
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->string('address_line', 255)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('contact_phone', 64)->nullable();
            $table->string('contact_email', 160)->nullable();
            $table->string('official_website_url', 500)->nullable();
            $table->string('official_booking_url', 500)->nullable();
            $table->text('transportation_guidance')->nullable();
            $table->text('accessibility_notes')->nullable();
            $table->text('policies')->nullable();
            $table->string('publication_status', 32)->default('draft'); // draft, pending_review, published, archived
            $table->string('verification_status', 32)->default('unverified'); // unverified, verified, stale, disputed
            $table->boolean('is_sample_data')->default(false);
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'city_id']);
            $table->index(['publication_status', 'primary_category_id']);
            $table->index('verification_status');
        });

        Schema::create('destination_category_assignments', function (Blueprint $table) {
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('destination_categories')->cascadeOnDelete();
            $table->primary(['destination_id', 'category_id']);
        });

        Schema::create('destination_amenities', function (Blueprint $table) {
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained('amenities')->cascadeOnDelete();
            $table->string('confirmation_status', 24)->default('unknown'); // confirmed_yes, confirmed_no, unknown
            $table->string('notes', 255)->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->primary(['destination_id', 'amenity_id']);
        });

        Schema::create('destination_cuisines', function (Blueprint $table) {
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('cuisine_id')->constrained('cuisines')->cascadeOnDelete();
            $table->string('confirmation_status', 24)->default('confirmed_yes');
            $table->primary(['destination_id', 'cuisine_id']);
        });

        Schema::create('destination_atmospheres', function (Blueprint $table) {
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('atmosphere_attribute_id')->constrained('atmosphere_attributes')->cascadeOnDelete();
            $table->string('confirmation_status', 24)->default('unknown'); // confirmed_yes, confirmed_no, unknown
            $table->primary(['destination_id', 'atmosphere_attribute_id']);
        });

        Schema::create('destination_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('price_unit_id')->constrained('price_units')->restrictOnDelete();
            $table->string('label', 120)->default('Standard');
            $table->decimal('amount_min_php', 10, 2);
            $table->decimal('amount_max_php', 10, 2)->nullable();
            $table->boolean('is_estimated')->default(false);
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();

            $table->index(['destination_id', 'price_unit_id']);
        });

        Schema::create('operating_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sun ... 6 = Sat
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->boolean('is_24_hours')->default(false);
            $table->string('notes', 160)->nullable();
            $table->unique(['destination_id', 'day_of_week']);
        });

        Schema::create('media_licenses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name', 140);
            $table->string('license_url', 500)->nullable();
            $table->boolean('requires_attribution')->default(true);
            $table->timestamps();
        });

        Schema::create('destination_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('media_license_id')->nullable()->constrained('media_licenses')->nullOnDelete();
            $table->string('file_path', 500);
            $table->string('alt_text', 255);
            $table->string('caption', 255)->nullable();
            $table->string('source_url', 500)->nullable();
            $table->string('attribution', 255)->nullable();
            $table->boolean('is_illustrative')->default(false);
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('information_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('source_type', 64); // official_tourism, lgu, official_website, licensed_dataset, admin_submission
            $table->string('base_url', 500)->nullable();
            $table->string('reliability_tier', 32)->default('standard');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('source_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('information_source_id')->constrained('information_sources')->restrictOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained('destinations')->nullOnDelete();
            $table->string('source_url', 500)->nullable();
            $table->json('extracted_payload')->nullable();
            $table->string('review_status', 32)->default('pending'); // pending, accepted, rejected, duplicate
            $table->timestamp('retrieved_at')->useCurrent();
            $table->timestamps();

            $table->index(['review_status', 'retrieved_at']);
        });

        Schema::create('verification_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32); // verified, needs_update, disputed, outdated
            $table->text('evidence_notes')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('publication_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('reason')->nullable();
            $table->timestamp('transitioned_at')->useCurrent();
        });

        Schema::create('correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('field_name', 96);
            $table->text('suggested_correction');
            $table->string('source_url', 500)->nullable();
            $table->string('status', 32)->default('open'); // open, reviewing, resolved, dismissed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correction_requests');
        Schema::dropIfExists('publication_records');
        Schema::dropIfExists('verification_records');
        Schema::dropIfExists('source_observations');
        Schema::dropIfExists('information_sources');
        Schema::dropIfExists('destination_media');
        Schema::dropIfExists('media_licenses');
        Schema::dropIfExists('operating_hours');
        Schema::dropIfExists('destination_prices');
        Schema::dropIfExists('destination_atmospheres');
        Schema::dropIfExists('destination_cuisines');
        Schema::dropIfExists('destination_amenities');
        Schema::dropIfExists('destination_category_assignments');
        Schema::dropIfExists('destinations');
    }
};
