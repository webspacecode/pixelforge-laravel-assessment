<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use App\Models\WebhookEvent;
use App\Services\GenerationState;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __invoke(Request $request, GenerationState $state)
    {
        $payload = $request->getContent();
        $parts = [];
        foreach (explode(',', (string) $request->header('Pixelforge-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[$key] = $value;
        }
        $timestamp = (int) ($parts['t'] ?? 0);
        $secret = config('services.pixelforge.webhook_secret');
        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", (string) $secret);
        if (! $secret || ! hash_equals($expected, $parts['v1'] ?? '') || abs(time() - $timestamp) > 300) {
            abort(400, 'Invalid Pixelforge signature.');
        }

        $event = json_decode($payload, true);
        $eventId = $event['id'] ?? $request->header('Pixelforge-Event-Id');
        if (! $eventId) {
            abort(400, 'Missing event id.');
        }

        $inserted = true;
        try {
            WebhookEvent::create([
                'event_id' => $eventId,
                'event_type' => $event['type'] ?? $request->header('Pixelforge-Event-Type', ''),
                'payload' => $event,
            ]);
        } catch (\Illuminate\Database\QueryException $exception) {
            $inserted = false;
        }

        if (! $inserted || ($event['type'] ?? '') === 'ping') {
            return response()->noContent();
        }

        $object = $event['data']['object'] ?? null;
        if (! is_array($object) || empty($object['id'])) {
            return response()->noContent();
        }

        $generation = Generation::where('provider_id', $object['id'])->first();
        if (! $generation) {
            $userId = (int) ($object['metadata']['app_user_id'] ?? 0);
            if ($userId && \App\Models\User::whereKey($userId)->exists()) {
                $generation = Generation::create([
                    'user_id' => $userId,
                    'provider_id' => $object['id'],
                    'idempotency_key' => 'webhook-'.$eventId,
                    'status' => 'queued',
                    'prompt' => $object['prompt'] ?? '',
                    'size' => $object['size'] ?? '1024x1024',
                    'quality' => $object['quality'] ?? 'medium',
                    'reference_images' => $object['reference_images'] ?? [],
                ]);
            }
        }

        if ($generation) {
            $state->sync($generation, $object);
        }

        return response()->noContent();
    }
}
