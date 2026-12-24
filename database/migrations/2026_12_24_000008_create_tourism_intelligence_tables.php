<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('source_collection_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('information_source_id')->constrained('information_sources')->cascadeOnDelete();
            $table->string('status', 32)->default('queued'); // queued, running, completed, failed
            $table->unsignedInteger('items_discovered')->default(0);
            $table->unsignedInteger('items_extracted')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('duplicate_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_a_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('destination_b_id')->constrained('destinations')->cascadeOnDelete();
            $table->string('similarity_reason', 255);
            $table->string('status', 32)->default('pending'); // pending, separate, merged
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['destination_a_id', 'destination_b_id']);
        });

        Schema::create('proposed_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained('destinations')->cascadeOnDelete();
            $table->foreignId('source_observation_id')->nullable()->constrained('source_observations')->nullOnDelete();
            $table->string('field_name', 80);
            $table->text('current_value')->nullable();
            $table->text('proposed_value')->nullable();
            $table->string('status', 32)->default('pending'); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'destination_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('mfa_enabled')->default(false)->after('password');
            $table->text('totp_secret')->nullable()->after('mfa_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['mfa_enabled', 'totp_secret']);
        });
        Schema::dropIfExists('proposed_updates');
        Schema::dropIfExists('duplicate_candidates');
        Schema::dropIfExists('source_collection_jobs');
    }
};
