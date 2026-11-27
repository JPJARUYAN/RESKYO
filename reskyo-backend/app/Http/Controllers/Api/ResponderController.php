<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ResponderLocation;
use App\Models\VolunteerResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ResponderController extends Controller
{
    /**
     * PATCH /api/responders/me/availability
     *
     * Responder toggles availability_status (available | on_shift | offline).
     */
    public function updateAvailability(Request $request): JsonResponse
    {
        $responder = $request->user()->volunteerResponder;

        if (! $responder) {
            return response()->json(['message' => 'No responder profile for this account.'], 403);
        }

        $data = $request->validate([
            'availability_status' => ['required', 'string', Rule::in(VolunteerResponder::availabilityStatuses())],
        ]);

        $responder->forceFill(['availability_status' => $data['availability_status']])->save();

        return response()->json(['volunteer_responder' => $responder->fresh()]);
    }

    /**
     * PATCH /api/responders/me/location
     *
     * Responder reports current GPS; updates the live column pair used by the
     * matching geofence and appends to the responder_locations history.
     */
    public function updateLocation(Request $request): JsonResponse
    {
        $responder = $request->user()->volunteerResponder;

        if (! $responder) {
            return response()->json(['message' => 'No responder profile for this account.'], 403);
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'captured_at' => ['nullable', 'date'],
        ]);

        $responder->forceFill([
            'current_latitude' => $data['latitude'],
            'current_longitude' => $data['longitude'],
        ])->save();

        ResponderLocation::create([
            'volunteer_responder_id' => $responder->id,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'captured_at' => $data['captured_at'] ?? now(),
        ]);

        return response()->json(['volunteer_responder' => $responder->fresh()]);
    }
}
