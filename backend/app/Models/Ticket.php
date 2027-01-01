<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = ['seat_id', 'code', 'idempotency_key', 'passenger_name', 'price_cents'];

    protected function casts(): array
    {
        return ['seat_id' => 'integer', 'price_cents' => 'integer'];
    }

    /** @return BelongsTo<Seat, $this> */
    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }
}
