<?php

namespace App\Domains\Destinations\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationRecord extends Model
{
    protected $fillable = ['destination_id', 'reviewer_id', 'status', 'evidence_notes', 'reviewed_at'];

    protected $casts = ['reviewed_at' => 'datetime'];
}
