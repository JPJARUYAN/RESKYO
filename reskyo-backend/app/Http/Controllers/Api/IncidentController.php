<?php

namespace App\Http\Controllers\Api;

use App\Events\IncidentDispatched;
use App\Events\IncidentStatusChanged;
use App\Http\Controllers\Controller;
use App\Jobs\AssessIncident;
use App\Models\EmergencyIncident;
use App\Services\ProneAreaService;
use App\Services\ResponderMatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IncidentController extends Controller
{
    /**
     * GET /api/incidents - incidents reported by the authenticated user
     * (CDRRMO sees all). Feeds the resident "track my reports" screen.
     */
    public function index(Request $request): JsonResponse
    {
        $query = EmergencyIncident::with(['incidentType', 'barangay', 'proneArea.incidentType'])
            ->latest('created_at');

        if (! $request->user()->isCdrrmoPersonnel()) {
            $query->where('reporter_id', $request->user()->id);
        }

        $incidents = $query
            ->limit(min((int) $request->query('limit', 50), 200))
            ->get();

        return response()->json(['incidents' => $incidents]);
    }

    /**
     * POST /api/incidents
     *
     * Create a resident report. Idempotent via client_reference (UUID the app
     * generates before the request) so a retried submission never duplicates
     * an incident after a flaky connection.
     */
    public function store(Request $request): JsonResponse
    {
        // The app may send the idempotency UUID as a header instead of the body.
        $idempotencyKey = $request->header('X-Idempotency-Key');

        if ($idempotencyKey !== null) {
            if (! Str::isUuid($idempotencyKey)) {
                throw ValidationException::withMessages([
                    'client_reference' => 'The X-Idempotency-Key header must be a valid UUID.',
                ]);
            }

            $request->merge(['client_reference' => $idempotencyKey]);
        }

        $data = $request->validate([
            'client_reference' => ['required', 'uuid'],
            'incident_type_id' => ['required', 'integer', 'exists:incident_types,id'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,id'],
            'description' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'file', 'image', 'max:5120'],
            'reported_at' => ['nullable', 'date'],
        ]);

        // Chapter I 1.4.1 / Chapter II 2.5.1: RESKYO is scoped to Digos City.
        $bounds = config('digos.bounds');
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        if ($latitude < $bounds['min_lat'] || $latitude > $bounds['max_lat']
            || $longitude < $bounds['min_lng'] || $longitude > $bounds['max_lng']) {
            throw ValidationException::withMessages([
                'latitude' => 'The incident location must be inside Digos City.',
                'longitude' => 'The incident location must be inside Digos City.',
            ]);
        }

        // Idempotency: a previously-saved client_reference returns the existing incident.
        $existing = EmergencyIncident::where('client_reference', $data['client_reference'])->first();
        if ($existing) {
            return response()->json(['incident' => $existing->load(['incidentType', 'barangay', 'proneArea.incidentType'])], 200);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('incidents', 'public');
        }

        $incident = EmergencyIncident::create([
            'client_reference' => $data['client_reference'],
            'reporter_id' => $request->user()->id,
            'incident_type_id' => $data['incident_type_id'],
            'prone_area_id' => ProneAreaService::resolveFor(
                (float) $data['latitude'],
                (float) $data['longitude'],
                (int) $data['incident_type_id']
            )?->id,
            'barangay_id' => $data['barangay_id'] ?? null,
            'description' => $data['description'],
            'photo' => $photoPath,
            'source' => $request->user()->isResident()
                ? EmergencyIncident::SOURCE_APP
                : EmergencyIncident::SOURCE_RESPONDER_APP,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'reported_at' => $data['reported_at'] ?? now(),
        ]);

        $incident->recordUpdate(
            'report_submitted',
            'Incident report submitted by '.$request->user()->name.'.',
            $request->user()
        );

        AssessIncident::dispatch($incident);

        return response()->json([
            'incident' => $incident->load(['incidentType', 'barangay', 'proneArea.incidentType']),
        ], 201);
    }

    /**
     * GET /api/incidents/{id}
     */
    public function show(Request $request, EmergencyIncident $incident): JsonResponse
    {
        $this->authorize('view', $incident);

        return response()->json([
            'incident' => $incident->load([
                'incidentType',
                'proneArea.incidentType',
                'barangay',
                'dispatches.volunteerResponder.user',
                'incidentUpdates',
            ]),
        ]);
    }

    /**
     * POST /api/incidents/{incident}/verify-and-dispatch
     *
     * CDRRMO verification: matches nearby available responders, creates dispatch
     * rows, flips the incident to "dispatched", records the audit trail and
     * fires the IncidentDispatched event (notifications + dashboard broadcast).
     */
    public function verifyAndDispatch(
        Request $request,
        EmergencyIncident $incident,
        ResponderMatchingService $matcher
    ): JsonResponse {
        $this->authorize('verify', $incident);
        $this->authorize('dispatch', $incident);

        $data = $request->validate([
            'radius_km' => ['sometimes', 'numeric', 'between:0.5,20'],
        ]);
        $radius = (float) ($data['radius_km'] ?? ResponderMatchingService::DEFAULT_RADIUS_KM);

        $previousStatus = $incident->status;

        $dispatches = DB::transaction(function () use ($incident, $matcher, $radius, $request) {
            $dispatches = $matcher->dispatchNearest($incident, $radius);

            $incident->forceFill([
                'status' => EmergencyIncident::STATUS_DISPATCHED,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ])->save();

            $incident->recordUpdate(
                'incident_verified',
                'Incident verified and '.$dispatches->count().' responder(s) dispatched.',
                $request->user()
            );
            $incident->recordUpdate(
                'dispatched',
                'Dispatch assigned to '.$dispatches->count().' nearby responder(s).',
                $request->user()
            );

            return $dispatches;
        });

        // Notify the reporter that their incident was verified and dispatched (§2.5.3.5).
        event(new IncidentStatusChanged($incident->fresh(), $previousStatus));

        if ($dispatches->isNotEmpty()) {
            event(new IncidentDispatched($incident->fresh()->load('dispatches.volunteerResponder.user')));
        }

        return response()->json([
            'incident' => $incident->fresh()->load([
                'incidentType',
                'barangay',
                'dispatches.volunteerResponder.user',
            ]),
            'dispatched' => $dispatches->count(),
        ]);
    }
}
