<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InboundSmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Chapter II 2.5.1.16 — inbound SMS webhook.
 *
 * The sms-gate.app Android phone posts every received text here. The endpoint
 * is unauthenticated (the gateway cannot mint Sanctum tokens) but is protected
 * by a shared secret in the webhook URL or the X-SMS-Gateway-Token header.
 * An optional HMAC-SHA256 signature over the raw body is verified when
 * X-SMS-Signature is present.
 */
class SmsInboundController extends Controller
{
    public function store(Request $request, InboundSmsService $inbound): JsonResponse
    {
        $token = (string) config('services.sms_gateway.inbound_token');

        if ($token === '') {
            abort(503, 'Inbound SMS is not configured (set SMS_INBOUND_TOKEN).');
        }

        $signature = (string) $request->header('X-SMS-Signature', '');

        if ($signature !== '') {
            $expected = hash_hmac('sha256', $request->getContent(), $token);

            if (! hash_equals($expected, Str::lower($signature))) {
                abort(401, 'Invalid SMS signature.');
            }
        } else {
            $provided = (string) (
                $request->header('X-SMS-Gateway-Token')
                ?: $request->bearerToken()
                ?: $request->query('token')
                ?: $request->input('token')
            );

            if ($provided === '' || ! hash_equals($token, $provided)) {
                abort(401, 'Invalid SMS gateway token.');
            }
        }

        $result = $inbound->receive($request->all());

        Log::info('Inbound SMS processed', [
            'incident_id' => $result['incident']->id,
            'created' => $result['created'],
        ]);

        return response()->json([
            'ok' => true,
            'created' => $result['created'],
            'incident' => $result['incident'],
        ], $result['created'] ? 201 : 200);
    }
}
