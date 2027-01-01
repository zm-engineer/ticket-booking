<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hold extends Model
{
    protected $fillable = ['seat_id', 'token', 'expires_at'];

    protected function casts(): array
    {
        return ['seat_id' => 'integer', 'expires_at' => 'immutable_datetime'];
    }

    public function isActive(): bool
    {
        return $this->expires_at->isFuture();
    }

    /** @return BelongsTo<Seat, $this> */
    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }
}
