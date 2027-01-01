<?php

return [
    // Minutes that a seat stays reserved while the buyer finishes the purchase.
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 5),
];
