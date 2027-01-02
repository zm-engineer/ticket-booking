<?php

return [
    // Minutes that a seat stays reserved while the buyer finishes the purchase.
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 5),

    // The travellers search by day in this time zone. The database stores the times in UTC.
    'timezone' => 'Europe/Madrid',
];
