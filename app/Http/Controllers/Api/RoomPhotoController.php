<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RoomPhotoController extends Controller
{
    public function store(Request $request, Room $room)
    {
        $user = $request->user();
        if ($user->role !== 'owner' || $room->kost->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $path = $request->file('photo')->store('room_photos', 'public');
        $photoUrl = Storage::url($path);

        $isPrimary = (bool) ($validated['is_primary'] ?? false);

        if ($isPrimary) {
            $room->photos()->update(['is_primary' => false]);
        }

        $roomPhoto = RoomPhoto::create([
            'room_id' => $room->id,
            'photo_url' => $photoUrl,
            'is_primary' => $isPrimary,
        ]);

        return response()->json([
            'data' => $roomPhoto,
        ], 201);
    }

    public function destroy(Request $request, RoomPhoto $photo)
    {
        $user = $request->user();
        if ($user->role !== 'owner' || $photo->room->kost->owner_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // Best-effort delete file on disk
        $prefix = '/storage/room_photos/';
        if (is_string($photo->photo_url) && str_starts_with($photo->photo_url, $prefix)) {
            $filename = substr($photo->photo_url, strlen($prefix));
            Storage::disk('public')->delete('room_photos/'.$filename);
        }

        $photo->delete();

        return response()->json([
            'message' => 'Photo deleted',
        ]);
    }
}
