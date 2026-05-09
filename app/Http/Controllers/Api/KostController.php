<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KostResource;
use App\Models\Kost;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KostController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'city' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['putra', 'putri', 'campur'])],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0'],
        ]);

        $query = Kost::query()->with(['owner', 'rooms.photos', 'rooms.facilities', 'facilities']);

        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('min_price') || $request->filled('max_price')) {
            $min = $request->input('min_price');
            $max = $request->input('max_price');

            $query->whereHas('rooms', function ($roomQuery) use ($min, $max) {
                if ($min !== null) {
                    $roomQuery->where('price', '>=', $min);
                }
                if ($max !== null) {
                    $roomQuery->where('price', '<=', $max);
                }
            });
        }

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $latitude = (float) $request->input('latitude');
            $longitude = (float) $request->input('longitude');
            $radius = (float) ($request->input('radius') ?? 5);

            $query->selectRaw(
                "kosts.*, ( 6371 * acos( cos( radians(?) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians(?) ) + sin( radians(?) ) * sin( radians( latitude ) ) ) ) AS distance",
                [$latitude, $longitude, $latitude]
            )
                ->having('distance', '<', $radius)
                ->orderBy('distance', 'asc');
        }

        return KostResource::collection($query->get());
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'owner') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'type' => ['required', Rule::in(['putra', 'putri', 'campur'])],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $kost = Kost::create([
            'owner_id' => $user->id,
            'name' => $validated['name'],
            'description' => $validated['description'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'province' => $validated['province'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'type' => $validated['type'],
        ]);

        if (!empty($validated['facilities'])) {
            $kost->facilities()->sync($validated['facilities']);
        }

        return (new KostResource($kost->load(['owner', 'rooms.photos', 'rooms.facilities', 'facilities'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Kost $kost)
    {
        return new KostResource($kost->load(['owner', 'rooms.photos', 'rooms.facilities', 'facilities']));
    }

    public function update(Request $request, Kost $kost)
    {
        $user = $request->user();
        if ($user->role !== 'owner' || $kost->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'city' => ['sometimes', 'required', 'string', 'max:255'],
            'province' => ['sometimes', 'required', 'string', 'max:255'],
            'latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'type' => ['sometimes', 'required', Rule::in(['putra', 'putri', 'campur'])],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $kost->fill($validated);
        $kost->save();

        if ($request->has('facilities')) {
            $kost->facilities()->sync($validated['facilities'] ?? []);
        }

        return new KostResource($kost->load(['owner', 'rooms.photos', 'rooms.facilities', 'facilities']));
    }

    public function destroy(Request $request, Kost $kost)
    {
        $user = $request->user();
        if ($user->role !== 'owner' || $kost->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $kost->delete();

        return response()->json([
            'message' => 'Kost deleted',
        ]);
    }

    public function myKosts(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'owner') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'data' => Kost::where('owner_id', $user->id)
                ->with(['owner', 'rooms.photos', 'rooms.facilities', 'facilities'])
                ->withCount('favorites')
                ->get(),
        ]);
    }
}
