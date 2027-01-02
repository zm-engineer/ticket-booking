<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchTripsRequest;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TripController extends Controller
{
    public function index(SearchTripsRequest $request): AnonymousResourceCollection
    {
        $trips = Trip::query()
            ->where('origin', $request->validated('origin'))
            ->where('destination', $request->validated('destination'))
            ->departingOn($request->day())
            ->withCount(['seats as available_seats_count' => fn ($seats) => $seats->available()])
            ->orderBy('departs_at')
            ->get();

        return TripResource::collection($trips);
    }
}
