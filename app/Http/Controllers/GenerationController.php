<?php

namespace App\Http\Controllers;

use App\Models\Generation;
use App\Services\GenerationState;
use App\Services\PixelforgeClient;
use App\Services\PixelforgePricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class GenerationController extends Controller
{
    public function index(PixelforgeClient $client)
    {
        $pricing = $client->pricing();
        $generations = auth()->user()->generations()
            ->latest()
            ->paginate(20)
            ->through(fn (Generation $generation) => $this->serialize($generation));

        return Inertia::render('Dashboard', [
            'generations' => $generations,
            'pricing' => $pricing,
            'balanceNanos' => auth()->user()->credit_balance_nanos,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function estimate(Request $request, PixelforgeClient $client)
    {
        $data = $request->validate([
            'prompt' => ['required','string','max:4000'],
            'size' => ['required','in:1024x1024,1536x1024,1024x1536'],
            'quality' => ['required','in:low,medium,high'],
            'reference_images' => ['nullable','array','max:4'],
            'reference_images.*' => ['url:http,https'],
        ]);
        $pricing = $client->pricing();
        $estimate = PixelforgePricing::estimate(
            $pricing,
            $data['prompt'],
            $data['size'],
            $data['quality'],
            $data['reference_images'] ?? []
        );
        return response()->json([
            'provider' => PixelforgePricing::formatNanos($estimate['provider_nanos']),
            'user' => PixelforgePricing::formatNanos($estimate['user_nanos']),
            'nanos' => $estimate['user_nanos'],
        ]);
    }

    public function store(Request $request, PixelforgeClient $client, GenerationState $state)
    {
        $data = $request->validate([
            'prompt' => ['required','string','max:4000'],
            'size' => ['required','in:1024x1024,1536x1024,1024x1536'],
            'quality' => ['required','in:low,medium,high'],
            'reference_images' => ['nullable','array','max:4'],
            'reference_images.*' => ['url:http,https'],
            'idempotency_key' => ['required','string','max:255'],
        ]);

        $pricing = $client->pricing();
        $estimate = PixelforgePricing::estimate(
            $pricing,
            $data['prompt'],
            $data['size'],
            $data['quality'],
            $data['reference_images'] ?? []
        );

        $user = auth()->user();
        $existing = Generation::where('idempotency_key', $data['idempotency_key'])->first();
        if ($existing) {
            return back();
        }

        if ($user->credit_balance_nanos < $estimate['user_nanos']) {
            throw ValidationException::withMessages([
                'prompt' => 'You cannot afford the estimated maximum cost for this generation.',
            ]);
        }

        DB::transaction(function () use ($user, $estimate) {
            $user = \App\Models\User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->credit_balance_nanos < $estimate['user_nanos']) {
                throw ValidationException::withMessages(['prompt' => 'Insufficient credits.']);
            }
            $user->credit_balance_nanos -= $estimate['user_nanos'];
            $user->save();
        });

        try {
            $object = $client->create([
                'prompt' => $data['prompt'],
                'size' => $data['size'],
                'quality' => $data['quality'],
                'reference_images' => $data['reference_images'] ?? [],
                'metadata' => ['app_user_id' => (string) $user->id],
            ], $data['idempotency_key']);
        } catch (\Throwable $exception) {
            DB::transaction(function () use ($user, $estimate) {
                $locked = \App\Models\User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $locked->credit_balance_nanos += $estimate['user_nanos'];
                $locked->save();
            });
            $body = method_exists($exception, 'response') && $exception->response
                ? $exception->response->json('error')
                : null;
            throw ValidationException::withMessages([
                'prompt' => $body['message'] ?? 'Pixelforge rejected the generation.',
            ]);
        }

        $generation = Generation::where('provider_id', $object['id'])->first();
        if ($generation) {
            $generation->fill([
                'idempotency_key' => $generation->idempotency_key ?: $data['idempotency_key'],
                'estimated_provider_cost_nanos' => $estimate['provider_nanos'],
                'estimated_user_cost_nanos' => $estimate['user_nanos'],
                'reserved_user_cost_nanos' => $generation->settled ? 0 : $estimate['user_nanos'],
            ]);
            $generation->save();
        } else {
            $generation = Generation::create([
                'user_id' => $user->id,
                'provider_id' => $object['id'],
                'idempotency_key' => $data['idempotency_key'],
                'status' => $object['status'],
                'prompt' => $object['prompt'],
                'size' => $object['size'],
                'quality' => $object['quality'],
                'reference_images' => $object['reference_images'],
                'usage' => $object['usage'],
                'rates' => $object['rates'],
                'image_url' => $object['image_url'],
                'estimated_provider_cost_nanos' => $estimate['provider_nanos'],
                'estimated_user_cost_nanos' => $estimate['user_nanos'],
                'reserved_user_cost_nanos' => $estimate['user_nanos'],
                'provider_created_at' => $object['created_at'] ?? null,
            ]);
        }

        $generation = $state->sync($generation, $object);

        return redirect()->route('generations.index');
    }

    public function refresh(Generation $generation, PixelforgeClient $client, GenerationState $state)
    {
        abort_unless($generation->user_id === auth()->id(), 404);
        $object = $client->generation($generation->provider_id);
        return response()->json(['generation' => $this->serialize($state->sync($generation, $object))]);
    }

    public function buyCredits(Request $request)
    {
        $request->validate(['amount' => ['required','integer','min:1','max:100']]);
        $amount = $request->integer('amount') * 1000000000;
        DB::transaction(function () use ($amount) {
            $user = \App\Models\User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
            $user->credit_balance_nanos += $amount;
            $user->save();
            \App\Models\CreditTransaction::create([
                'user_id' => $user->id,
                'type' => 'purchase',
                'amount_nanos' => $amount,
                'description' => 'Fake credit purchase',
            ]);
        });
        return back();
    }

    private function serialize(Generation $generation): array
    {
        return [
            'id' => $generation->id,
            'provider_id' => $generation->provider_id,
            'status' => $generation->status,
            'prompt' => $generation->prompt,
            'size' => $generation->size,
            'quality' => $generation->quality,
            'image_url' => $generation->image_url,
            'estimated_provider' => PixelforgePricing::formatNanos($generation->estimated_provider_cost_nanos),
            'estimated_user' => PixelforgePricing::formatNanos($generation->estimated_user_cost_nanos),
            'actual_provider' => $generation->actual_provider_cost_nanos ? PixelforgePricing::formatNanos($generation->actual_provider_cost_nanos) : null,
            'actual_user' => $generation->actual_user_cost_nanos ? PixelforgePricing::formatNanos($generation->actual_user_cost_nanos) : null,
            'error' => $generation->error_message,
            'created_at' => $generation->created_at,
        ];
    }
}
