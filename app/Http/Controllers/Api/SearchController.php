<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SearchController extends Controller
{
    public function nearby(Request $request)
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0'],
        ]);

        $latitude = (float) $request->input('latitude');
        $longitude = (float) $request->input('longitude');
        $radius = (float) ($request->input('radius') ?? 5);

        $kosts = Kost::selectRaw(
            "kosts.*, ( 6371 * acos( cos( radians(?) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians(?) ) + sin( radians(?) ) * sin( radians( latitude ) ) ) ) AS distance",
            [$latitude, $longitude, $latitude]
        )
            ->having('distance', '<', $radius)
            ->orderBy('distance', 'asc')
            ->with(['owner', 'rooms.photos', 'rooms.facilities', 'facilities'])
            ->get();

        return response()->json([
            'data' => $kosts,
        ]);
    }

    public function filter(Request $request)
    {
        $validated = $request->validate([
            'city' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['putra', 'putri', 'campur'])],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $query = Kost::query()->with(['owner', 'rooms.photos', 'rooms.facilities', 'facilities']);

        if (!empty($validated['city'])) {
            $query->where('city', $validated['city']);
        }

        if (!empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        if (array_key_exists('min_price', $validated) || array_key_exists('max_price', $validated)) {
            $min = $validated['min_price'] ?? null;
            $max = $validated['max_price'] ?? null;

            if ($min !== null || $max !== null) {
                $query->whereHas('rooms', function ($roomQuery) use ($min, $max) {
                    if ($min !== null) {
                        $roomQuery->where('price', '>=', $min);
                    }
                    if ($max !== null) {
                        $roomQuery->where('price', '<=', $max);
                    }
                });
            }
        }

        if (!empty($validated['facilities'])) {
            $facilityIds = $validated['facilities'];
            $query->whereHas('facilities', function ($facilityQuery) use ($facilityIds) {
                $facilityQuery->whereIn('facilities.id', $facilityIds);
            });
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }
}
