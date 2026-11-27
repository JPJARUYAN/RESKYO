<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\Resident;
use App\Models\User;
use App\Models\VolunteerResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\TransientToken;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register - create a resident or volunteer_responder account.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'string', 'in:resident,volunteer_responder'],
            // Chapter II 2.5.4.1: contact number is required so the CDRRMO can
            // reach the reporter/volunteer. Both profile tables are NOT NULL.
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,id'],
            // Responder extras
            'skills' => ['nullable', 'array'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
        ]);

        if ($user->isVolunteerResponder()) {
            VolunteerResponder::create([
                'user_id' => $user->id,
                'phone' => $data['phone'],
                'skills' => $data['skills'] ?? null,
                'assigned_barangay_id' => $data['barangay_id'] ?? null,
                'availability_status' => VolunteerResponder::AVAILABILITY_UNAVAILABLE,
                // Chapter II 2.2.2.3 / 2.5.3.1: approval is granted by CDRRMO.
                'is_approved' => false,
                'approved_at' => null,
            ]);
        } else {
            Resident::create([
                'user_id' => $user->id,
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'barangay_id' => $data['barangay_id'] ?? null,
            ]);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load(['resident', 'volunteerResponder']),
        ], 201);
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::validate($data)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        $user = User::where('email', $data['email'])->firstOrFail();

        // Chapter II 2.6.2: deactivated accounts must not be able to sign in,
        // even with the correct password.
        if (! $user->is_active) {
            return response()->json([
                'message' => 'This account has been deactivated. Contact the CDRRMO.',
            ], 403);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load(['resident', 'volunteerResponder']),
        ]);
    }

    /**
     * POST /api/auth/logout - revoke the current token.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof TransientToken) {
            return response()->json(['message' => 'Logged out.']);
        }

        $token->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * POST /api/device-tokens - upsert the client's FCM registration token.
     */
    public function storeDeviceToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'platform' => ['sometimes', 'string', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $deviceToken = DeviceToken::updateOrCreate(
            ['user_id' => $request->user()->id, 'token' => $data['token']],
            [
                'platform' => $data['platform'] ?? 'android',
                'device_name' => $data['device_name'] ?? null,
                'last_used_at' => now(),
            ]
        );

        return response()->json(['message' => 'Device token registered.', 'device_token' => $deviceToken]);
    }
}
