<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use Illuminate\Http\Request;

class OwnerDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'owner') {
            return response()->json([
                'message' => 'Forbidden',
            ], 403);
        }

        $kosts = Kost::where('owner_id', $user->id)
            ->with(['owner', 'rooms.photos', 'rooms.facilities', 'facilities'])
            ->withCount('favorites')
            ->get();

        return response()->json([
            'data' => [
                'total_kosts' => $kosts->count(),
                'total_rooms' => $kosts->sum(fn ($kost) => $kost->rooms->count()),
                'total_favorites' => $kosts->sum('favorites_count'),
                'kosts' => $kosts,
            ],
        ]);
    }
}
