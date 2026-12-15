<?php

use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminRideController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminVehicleController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RideController;
use App\Http\Controllers\RouteProxyController;
use App\Http\Controllers\VehicleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Inertia pages
Route::get('/', [RideController::class, 'home'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');

// Legacy redirect routes -> Unified Single-Map Workspace
Route::redirect('/publish', '/?mode=publish');
Route::redirect('/dashboard', '/?mode=rides');
Route::redirect('/rides', '/');
Route::redirect('/rides/explore', '/');
Route::get('/rides/{id}', fn (string $id) => redirect('/?rideId='.urlencode($id)));
Route::get('/trips/{id}', fn (string $id) => redirect('/?bookingId='.urlencode($id)));
Route::get('/driver/rides/{id}', fn (string $id) => redirect('/?driverRideId='.urlencode($id)));

// Auth actions (Session-based)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/auth/me', [AuthController::class, 'me']);

// Public spatial map search & ride detail JSON endpoints
Route::get('/live/rides/nearby', [RideController::class, 'nearby']);
Route::get('/live/rides/{ride}', [RideController::class, 'show']);
Route::get('/live/rides/{ride}/luggage-check', [RideController::class, 'luggageCheck']);

// Authenticated pages & direct endpoints
Route::middleware('auth')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile/kyc', [AuthController::class, 'submitKyc']);
    Route::get('/chat', [ChatController::class, 'index'])->name('chat');

    Route::get('/vehicles', [VehicleController::class, 'index']);
    Route::post('/vehicles', [VehicleController::class, 'store']);

    Route::get('/live/rides-mine', [RideController::class, 'myRides']);
    Route::post('/rides', [RideController::class, 'store']);
    Route::patch('/rides/{ride}/location', [RideController::class, 'updateLocation']);
    Route::get('/rides/{ride}/driver-live', [RideController::class, 'driverLive']);
    Route::post('/rides/{ride}/complete', [RideController::class, 'complete']);
    Route::post('/rides/{ride}/cancel', [RideController::class, 'cancel']);

    Route::post('/rides/{ride}/standby', [RideController::class, 'joinStandby']);
    Route::post('/standby/{standby}/claim', [RideController::class, 'claimStandby']);

    Route::get('/live/bookings-mine', [BookingController::class, 'myBookings']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::patch('/bookings/{booking}/respond', [BookingController::class, 'respond']);
    Route::post('/bookings/{booking}/counter-response', [BookingController::class, 'counterResponse']);
    Route::patch('/bookings/{booking}/pickup-stage', [BookingController::class, 'pickupStage']);
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    Route::get('/bookings/{booking}/live', [BookingController::class, 'live']);

    Route::get('/chats', [ChatController::class, 'rooms']);
    Route::post('/chats', [ChatController::class, 'openOrCreate']);
    Route::get('/chats/unread-count', [ChatController::class, 'unreadCount']);
    Route::get('/chats/{room}/messages', [ChatController::class, 'messages']);
    Route::post('/chats/{room}/messages', [ChatController::class, 'sendMessage']);
    Route::post('/chats/{room}/read', [ChatController::class, 'markRead']);

    Route::post('/reviews', [ReviewController::class, 'store']);
});

// Admin Console (Dedicated SOLID Controllers protected by EnsureUserIsAdmin)
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin');

    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
    Route::get('/users/{user}', [AdminUserController::class, 'show']);
    Route::patch('/users/{user}', [AdminController::class, 'updateUser']);
    Route::patch('/users/{user}/kyc', [AdminUserController::class, 'updateKyc']);
    Route::patch('/users/{user}/ban', [AdminUserController::class, 'toggleBan']);
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole']);

    Route::get('/rides', [AdminRideController::class, 'index'])->name('admin.rides');
    Route::post('/rides/{ride}/cancel', [AdminRideController::class, 'cancel']);
    Route::delete('/rides/{ride}', [AdminRideController::class, 'destroy']);

    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('admin.bookings');
    Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel']);

    Route::get('/vehicles', [AdminVehicleController::class, 'index'])->name('admin.vehicles');
    Route::delete('/vehicles/{vehicle}', [AdminVehicleController::class, 'destroy']);

    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('admin.reviews');
    Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy']);
    Route::get('/chats/{room}', [AdminReviewController::class, 'chatTranscript']);
});

// Session-authenticated /api/* parity routes for 1:1 ported React components (zero CORS)
Route::prefix('api')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/route', RouteProxyController::class);
    Route::get('/saved-searches', fn (Request $request) => response()->json([
        'savedSearches' => $request->session()->get('saved_searches', []),
    ]));
    Route::post('/saved-searches', function (Request $request) {
        $list = $request->session()->get('saved_searches', []);
        $entry = [
            'id' => uniqid('ss-'),
            'originName' => (string) $request->input('originName', ''),
            'destName' => (string) $request->input('destName', ''),
        ];
        array_unshift($list, $entry);
        $request->session()->put('saved_searches', array_slice($list, 0, 6));

        return response()->json(['savedSearch' => $entry], 201);
    });

    Route::get('/rides/nearby', [RideController::class, 'nearby']);
    Route::get('/rides/my-rides', [RideController::class, 'myRides'])->middleware('auth');
    Route::get('/rides/{ride}', [RideController::class, 'show']);
    Route::match(['get', 'post'], '/rides/{ride}/luggage-check', [RideController::class, 'luggageCheck']);

    Route::middleware('auth')->group(function () {
        Route::post('/profile/kyc', [AuthController::class, 'submitKyc']);
        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::post('/vehicles', [VehicleController::class, 'store']);

        Route::post('/rides', [RideController::class, 'store']);
        Route::patch('/rides/{ride}', [RideController::class, 'update']);
        Route::delete('/rides/{ride}', [RideController::class, 'cancel']);
        Route::patch('/rides/{ride}/location', [RideController::class, 'updateLocation']);
        Route::get('/rides/{ride}/driver-live', [RideController::class, 'driverLive']);

        Route::get('/bookings/my-bookings', [BookingController::class, 'myBookings']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::get('/bookings/{booking}/live', [BookingController::class, 'live']);
        Route::patch('/bookings/{booking}/respond', [BookingController::class, 'respond']);
        Route::post('/bookings/{booking}/counter-response', [BookingController::class, 'counterResponse']);
        Route::patch('/bookings/{booking}/pickup-stage', [BookingController::class, 'pickupStage']);
        Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);

        Route::post('/standby', [RideController::class, 'standbyStore']);
        Route::patch('/standby/{standby}', [RideController::class, 'claimStandby']);
        Route::delete('/standby/{standby}', [RideController::class, 'standbyDestroy']);

        Route::get('/chats', [ChatController::class, 'rooms']);
        Route::post('/chats', [ChatController::class, 'openOrCreate']);
        Route::get('/chats/unread-count', [ChatController::class, 'unreadCount']);
        Route::get('/chats/{room}/messages', [ChatController::class, 'messages']);
        Route::post('/chats/{room}/messages', [ChatController::class, 'sendMessage']);
        Route::post('/chats/{room}/read', [ChatController::class, 'markRead']);

        Route::post('/reviews', [ReviewController::class, 'store']);
    });

    Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::patch('/users/{user}', [AdminController::class, 'updateUser']);
        Route::get('/rides', [AdminController::class, 'rides']);
        Route::delete('/rides/{ride}', [AdminController::class, 'deleteRide']);
    });
});
