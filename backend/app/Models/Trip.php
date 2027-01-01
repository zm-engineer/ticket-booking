<?php

namespace App\Models;

use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    protected $fillable = ['origin', 'destination', 'departs_at', 'arrives_at', 'price_cents'];

    protected function casts(): array
    {
        return [
            'departs_at' => 'immutable_datetime',
            'arrives_at' => 'immutable_datetime',
            'price_cents' => 'integer',
        ];
    }

    public function hasDeparted(): bool
    {
        return $this->departs_at->isPast();
    }

    /** @return HasMany<Seat, $this> */
    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }
}
