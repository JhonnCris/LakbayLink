<?php

namespace App\Domains\TripPlanning\Models;

use App\Models\User;
use App\Services\FirebasePush;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Itinerary extends Model
{
    protected $fillable = [
        'user_id', 'title', 'destination_area', 'start_date', 'end_date',
        'travelers_count', 'nights_count', 'budget_limit_php', 'notes',
        'visibility', 'is_archived', 'share_token',
        'share_include_budget', 'share_include_notes', 'share_revoked_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'budget_limit_php' => 'float',
        'is_archived' => 'boolean',
        'share_include_budget' => 'boolean',
        'share_include_notes' => 'boolean',
        'share_revoked_at' => 'datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<ItineraryDay, $this> */
    public function days(): HasMany
    {
        return $this->hasMany(ItineraryDay::class)->orderBy('day_number');
    }

    public function isActivelyShared(): bool
    {
        return $this->visibility === 'link_only'
            && ! empty($this->share_token)
            && $this->share_revoked_at === null;
    }

    public function generateShareToken(): string
    {
        $token = Str::random(48);
        $this->forceFill([
            'visibility' => 'link_only',
            'share_token' => $token,
            'share_revoked_at' => null,
        ])->save();

        return $token;
    }

    public function revokeShare(): void
    {
        $this->forceFill([
            'visibility' => 'private',
            'share_token' => null,
            'share_revoked_at' => now(),
        ])->save();
        FirebasePush::notify($this->user_id);
    }
}
