<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Kost $kost)
    {
        return response()->json([
            'data' => $kost->rooms()->with(['photos', 'facilities'])->get(),
        ]);
    }

    public function store(Request $request, Kost $kost)
    {
        $user = $request->user();
        if ($user->role !== 'owner' || $kost->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
            'size' => ['nullable', 'integer', 'min:0'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'description' => ['required', 'string'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $room = Room::create([
            'kost_id' => $kost->id,
            'name' => $validated['name'],
            'price' => $validated['price'],
            'is_available' => $validated['is_available'] ?? true,
            'size' => $validated['size'] ?? null,
            'capacity' => $validated['capacity'] ?? 1,
            'description' => $validated['description'],
        ]);

        if (!empty($validated['facilities'])) {
            $room->facilities()->sync($validated['facilities']);
        }

        return response()->json([
            'data' => $room->load(['photos', 'facilities', 'kost']),
        ], 201);
    }

    public function show(Room $room)
    {
        return response()->json([
            'data' => $room->load(['photos', 'facilities', 'kost.owner']),
        ]);
    }

    public function update(Request $request, Room $room)
    {
        $user = $request->user();
        $kost = $room->kost;
        if ($user->role !== 'owner' || $kost->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
            'size' => ['nullable', 'integer', 'min:0'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'description' => ['sometimes', 'required', 'string'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $room->fill($validated);
        $room->save();

        if ($request->has('facilities')) {
            $room->facilities()->sync($validated['facilities'] ?? []);
        }

        return response()->json([
            'data' => $room->load(['photos', 'facilities', 'kost']),
        ]);
    }

    public function destroy(Request $request, Room $room)
    {
        $user = $request->user();
        $kost = $room->kost;
        if ($user->role !== 'owner' || $kost->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $room->delete();

        return response()->json([
            'message' => 'Room deleted',
        ]);
    }
}
