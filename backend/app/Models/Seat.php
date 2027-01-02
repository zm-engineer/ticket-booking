<?php

namespace App\Models;

use App\Enums\SeatStatus;
use Database\Factories\SeatFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Seat extends Model
{
    /** @use HasFactory<SeatFactory> */
    use HasFactory;

    protected $fillable = ['trip_id', 'number'];

    protected function casts(): array
    {
        return ['trip_id' => 'integer', 'number' => 'integer'];
    }

    public function status(): SeatStatus
    {
        return match (true) {
            $this->ticket !== null => SeatStatus::Sold,
            $this->hold?->isActive() === true => SeatStatus::Held,
            default => SeatStatus::Available,
        };
    }

    /**
     * Same rule as status(), but for counting seats inside a query.
     *
     * @param  Builder<Seat>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereDoesntHave('ticket')
            ->whereDoesntHave('hold', fn (Builder $hold) => $hold->where('expires_at', '>', now()));
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** @return HasOne<Hold, $this> */
    public function hold(): HasOne
    {
        return $this->hasOne(Hold::class);
    }

    /** @return HasOne<Ticket, $this> */
    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }
}
