<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Trips of that day that have not departed yet. The database stores the times in UTC.
     *
     * @param  Builder<Trip>  $query
     */
    public function scopeDepartingOn(Builder $query, CarbonImmutable $day): void
    {
        $query->where('departs_at', '>=', $day->utc())
            ->where('departs_at', '<', $day->addDay()->utc())
            ->where('departs_at', '>', now());
    }

    /** @return HasMany<Seat, $this> */
    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }
}
