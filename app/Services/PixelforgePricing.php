<?php

namespace App\Services;

class PixelforgePricing
{
    public static function estimate(array $pricing, string $prompt, string $size, string $quality, array $references): array
    {
        $characters = mb_strlen($prompt);
        $estimatedText = (int) ceil(ceil($characters / 4) * 1.15);
        $imageTokens = count($references) * (int) $pricing['tokens']['per_reference_image'];
        $outputTokens = (int) $pricing['tokens']['output'][$quality][$size];
        $reasoningMax = (int) $pricing['tokens']['reasoning'][$quality]['max'];
        $rates = $pricing['rates'];

        $provider = self::costFromUsage([
            'input_text_tokens' => $estimatedText,
            'input_image_tokens' => $imageTokens,
            'output_tokens' => $outputTokens,
            'reasoning_tokens' => $reasoningMax,
        ], $rates);

        return [
            'provider_nanos' => $provider,
            'user_nanos' => self::markup($provider),
        ];
    }

    public static function costFromUsage(array $usage, array $rates): int
    {
        $cost = 0;
        foreach (['input_text_tokens', 'input_image_tokens', 'output_tokens', 'reasoning_tokens'] as $kind) {
            $tokens = (int) ($usage[$kind] ?? 0);
            $cost += $tokens * self::nanosPerToken($rates[$kind]);
        }
        return $cost;
    }

    public static function markup(int $providerNanos): int
    {
        $numerator = $providerNanos * 125;
        return intdiv($numerator + 50, 100);
    }

    private static function nanosPerToken(string $ratePerMillion): int
    {
        [$whole, $fraction] = array_pad(explode('.', $ratePerMillion, 2), 2, '0');
        $fraction = str_pad(substr($fraction, 0, 6), 6, '0');
        $scaledMillion = ((int) $whole * 1000000) + (int) $fraction;
        return intdiv($scaledMillion, 1000);
    }

    public static function formatNanos(int $nanos): string
    {
        $negative = $nanos < 0;
        $nanos = abs($nanos);
        $dollars = intdiv($nanos, 1000000000);
        $fraction = str_pad((string) ($nanos % 1000000000), 9, '0', STR_PAD_LEFT);
        return ($negative ? '-' : '').$dollars.'.'.$fraction;
    }
}
