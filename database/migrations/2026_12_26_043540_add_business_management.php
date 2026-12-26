<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->insert(['name' => 'business_owner', 'label' => 'Business owner', 'description' => 'Manage verified establishments through review.']);
        DB::table('destination_categories')->insert(['slug' => 'tourism-services', 'name' => 'Tourism services', 'sort_order' => 90, 'is_active' => true]);
        Schema::table('analytics_events', function (Blueprint $t) {
            $t->index(['destination_id', 'event_type', 'occurred_at'], 'listing_engagement');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('business_contact', 120)->nullable();
            $t->timestamp('business_suspended_at')->nullable();
        });
        Schema::create('business_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('destination_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('kind', 16);
            $t->string('status', 20)->default('pending');
            $t->string('pending_key', 64)->nullable()->unique();
            $t->string('version', 64)->nullable();
            $t->json('proposal');
            $t->longText('proof')->nullable();
            $t->longText('photo')->nullable();
            $t->string('feedback', 800)->nullable();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'id']);
            $t->index(['user_id', 'id']);
            $t->index(['destination_id', 'status']);
        });
        Schema::create('business_ownerships', function (Blueprint $t) {
            $t->foreignId('destination_id')->primary()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('status', 16);
            $t->unsignedInteger('revision')->default(1);
            $t->timestamps();
            $t->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        if (DB::table('business_requests')->exists() || DB::table('business_ownerships')->exists()
            || DB::table('role_user')->where('role_id', DB::table('roles')->where('name', 'business_owner')->value('id'))->exists()
            || DB::table('destinations')->where('primary_category_id', DB::table('destination_categories')->where('slug', 'tourism-services')->value('id'))->exists()) {
            throw new RuntimeException('Preserve business data before reverting this migration.');
        }
        Schema::table('analytics_events', fn (Blueprint $t) => $t->dropIndex('listing_engagement'));
        Schema::drop('business_ownerships');
        Schema::drop('business_requests');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['business_contact', 'business_suspended_at']));
        DB::table('roles')->where('name', 'business_owner')->delete();
        DB::table('destination_categories')->where('slug', 'tourism-services')->delete();
    }
};
