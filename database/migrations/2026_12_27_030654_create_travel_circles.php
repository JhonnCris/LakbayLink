<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circles', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('description', 400)->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('circle_members', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unique(['circle_id', 'user_id']);
            $t->index('user_id');
        });
        Schema::create('circle_invites', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('circle_id')->constrained()->cascadeOnDelete();
            $t->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $t->string('digest', 64)->unique();
            $t->timestamp('expires_at')->index();
            $t->unique(['circle_id', 'recipient_id']);
        });
        Schema::create('circle_blocks', function (Blueprint $t): void {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $t->primary(['user_id', 'blocked_id']);
            $t->index('blocked_id');
        });
        Schema::create('circle_notices', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('message');
            $t->timestamp('created_at');
            $t->index(['user_id', 'created_at']);
        });
        DB::statement('CREATE TABLE circle_locations (
member_id BIGINT PRIMARY KEY REFERENCES circle_members(id) ON DELETE CASCADE,
audience_through BIGINT NOT NULL CHECK(audience_through >= member_id),
session_key VARCHAR(64) NOT NULL UNIQUE,
approximate BOOLEAN NOT NULL,
latitude DOUBLE PRECISION NOT NULL CHECK(latitude BETWEEN -90 AND 90),
longitude DOUBLE PRECISION NOT NULL CHECK(longitude BETWEEN -180 AND 180),
accuracy DOUBLE PRECISION NOT NULL CHECK(accuracy BETWEEN 0 AND 100000),
sample BIGINT NOT NULL CHECK(sample > 0),
started_at TIMESTAMP NOT NULL,
expires_at TIMESTAMP NOT NULL CHECK(expires_at > started_at)
)');
        Schema::table('circle_locations', function (Blueprint $t): void {
            $t->index('expires_at');
        });
    }

    public function down(): void
    {
        foreach (['circle_locations', 'circle_notices', 'circle_blocks', 'circle_invites', 'circle_members', 'circles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
