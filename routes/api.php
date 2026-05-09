<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FacilityController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\KostController;
use App\Http\Controllers\Api\OwnerDashboardController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\RoomPhotoController;
use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Kosts
    Route::apiResource('kosts', KostController::class);
    Route::get('/my-kosts', [KostController::class, 'myKosts']);
    Route::get('/owner/dashboard', [OwnerDashboardController::class, 'index']);

    // Rooms (nested for index/store, shallow for show/update/destroy)
    Route::apiResource('kosts.rooms', RoomController::class)->shallow();

    // Room Photos (Camera Upload)
    Route::post('/rooms/{room}/photos', [RoomPhotoController::class, 'store']);
    Route::delete('/room-photos/{photo}', [RoomPhotoController::class, 'destroy']);

    // Favorites
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{kost}', [FavoriteController::class, 'destroy']);

    // Search
    Route::get('/search/nearby', [SearchController::class, 'nearby']);
    Route::get('/search/filter', [SearchController::class, 'filter']);

    // Facilities
    Route::get('/facilities', [FacilityController::class, 'index']);
});
