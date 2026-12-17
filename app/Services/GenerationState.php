<?php

namespace App\Services;

use App\Models\CreditTransaction;
use App\Models\Generation;
use Illuminate\Support\Facades\DB;

class GenerationState
{
    public function sync(Generation $generation, array $object): Generation
    {
        return DB::transaction(function () use ($generation, $object) {
            $generation = Generation::whereKey($generation->id)->lockForUpdate()->firstOrFail();
            $incomingStatus = $object['status'] ?? 'queued';
            $rank = ['queued' => 0, 'processing' => 1, 'succeeded' => 2, 'failed' => 2];
            $currentRank = $rank[$generation->status] ?? 0;
            $incomingRank = $rank[$incomingStatus] ?? 0;

            $currentFinal = in_array($generation->status, ['succeeded', 'failed'], true);
            if (! $currentFinal && $incomingRank >= $currentRank) {
                $generation->status = $incomingStatus;
            }

            $generation->prompt = $object['prompt'] ?? $generation->prompt;
            $generation->size = $object['size'] ?? $generation->size;
            $generation->quality = $object['quality'] ?? $generation->quality;
            $generation->reference_images = $object['reference_images'] ?? $generation->reference_images;
            $generation->usage = $object['usage'] ?? $generation->usage;
            $generation->rates = $object['rates'] ?? $generation->rates;
            $generation->image_url = $object['image_url'] ?? $generation->image_url;
            $generation->image_url_expires_at = $object['image_url_expires_at'] ?? $generation->image_url_expires_at;
            $generation->provider_created_at = $object['created_at'] ?? $generation->provider_created_at;
            $generation->provider_started_at = $object['started_at'] ?? $generation->provider_started_at;
            $generation->provider_completed_at = $object['completed_at'] ?? $generation->provider_completed_at;
            $generation->error_message = $object['error']['message'] ?? null;
            $generation->save();

            if (in_array($generation->status, ['succeeded', 'failed'], true) && ! $generation->settled) {
                $this->settle($generation);
            }

            return $generation->fresh();
        });
    }

    private function settle(Generation $generation): void
    {
        $user = $generation->user()->lockForUpdate()->firstOrFail();

        if ($generation->status === 'failed') {
            if ($generation->reserved_user_cost_nanos > 0) {
                $user->credit_balance_nanos += $generation->reserved_user_cost_nanos;
                $user->save();
                CreditTransaction::create([
                    'user_id' => $user->id,
                    'generation_id' => $generation->id,
                    'type' => 'refund',
                    'amount_nanos' => $generation->reserved_user_cost_nanos,
                    'description' => 'Refund for failed generation',
                ]);
            }
            $generation->actual_provider_cost_nanos = 0;
            $generation->actual_user_cost_nanos = 0;
        } else {
            $actualProvider = PixelforgePricing::costFromUsage(
                $generation->usage ?? [],
                $generation->rates ?? []
            );
            $actualUser = PixelforgePricing::markup($actualProvider);
            $generation->actual_provider_cost_nanos = $actualProvider;
            $generation->actual_user_cost_nanos = $actualUser;

            $difference = $actualUser - $generation->reserved_user_cost_nanos;
            if ($difference > 0) {
                $user->credit_balance_nanos -= $difference;
                $user->save();
                CreditTransaction::create([
                    'user_id' => $user->id,
                    'generation_id' => $generation->id,
                    'type' => 'charge',
                    'amount_nanos' => -$difference,
                    'description' => 'Additional charge for generation',
                ]);
            } elseif ($difference < 0) {
                $refund = -$difference;
                $user->credit_balance_nanos += $refund;
                $user->save();
                CreditTransaction::create([
                    'user_id' => $user->id,
                    'generation_id' => $generation->id,
                    'type' => 'refund',
                    'amount_nanos' => $refund,
                    'description' => 'Refund unused reserved credits',
                ]);
            }
        }

        $generation->settled = true;
        $generation->save();
    }
}
