<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\VehicleResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function register(RegisterRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'full_name' => $validated['full_name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'role' => 'PASSENGER',
            'kyc_status' => 'UNVERIFIED',
            'is_banned' => false,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['user' => (new UserResource($user))->resolve()], 201);
        }

        return redirect('/');
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            if ($request->wantsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['error' => 'Invalid email or password'], 401);
            }

            return back()->withErrors(['email' => 'Invalid email or password'])->onlyInput('email');
        }

        if ($user->is_banned) {
            if ($request->wantsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['error' => 'Account is banned'], 403);
            }

            return back()->withErrors(['email' => 'Account is banned'])->onlyInput('email');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['user' => (new UserResource($user))->resolve()]);
        }

        return redirect()->intended('/');
    }

    public function logout(Request $request): RedirectResponse|JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['ok' => true]);
        }

        return redirect('/login');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->load(['vehicles', 'reviewsReceived.reviewer:id,full_name']);
        }

        return response()->json([
            'user' => $user ? (new UserResource($user))->resolve() : null,
        ]);
    }

    public function profile(Request $request): Response
    {
        $user = $request->user();
        $vehicles = $user->vehicles()->latest()->get();
        $reviews = $user->reviewsReceived()->with('reviewer:id,full_name')->latest()->get();
        $completedRides = $user->drivenRides()->where('status', 'COMPLETED')->count()
            + $user->bookings()->where('status', 'CONFIRMED')->where('pickup_stage', 'COMPLETED')->count();

        return Inertia::render('Profile', [
            'profile' => [
                ...(new UserResource($user))->resolve(),
                'kycDocumentId' => $user->kyc_document_id,
                'completedRides' => $completedRides,
                'totalReviews' => $reviews->count(),
            ],
            'vehicles' => VehicleResource::collection($vehicles)->resolve(),
            'reviews' => $reviews,
        ]);
    }

    public function submitKyc(Request $request): RedirectResponse|JsonResponse
    {
        if (! $request->has('kyc_document_id') && $request->has('documentId')) {
            $request->merge(['kyc_document_id' => $request->input('documentId')]);
        }
        if (! $request->has('kyc_note') && $request->has('note')) {
            $request->merge(['kyc_note' => $request->input('note')]);
        }

        $validated = $request->validate([
            'kyc_document_id' => ['required', 'string', 'max:60'],
            'kyc_note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $user->update([
            'kyc_status' => 'PENDING',
            'kyc_document_id' => $validated['kyc_document_id'],
            'kyc_note' => $validated['kyc_note'] ?? null,
        ]);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['user' => (new UserResource($user->fresh()))->resolve()]);
        }

        return back()->with('success', 'KYC submitted for review.');
    }
}
