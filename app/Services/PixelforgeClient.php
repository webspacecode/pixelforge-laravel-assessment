<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PixelforgeClient
{
    private string $baseUrl = 'https://pixelforge.promptedit.dev/v1';

    public function pricing(): array
    {
        return Http::acceptJson()->get($this->baseUrl.'/pricing')->throw()->json();
    }

    public function create(array $parameters, string $idempotencyKey): array
    {
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $response = Http::acceptJson()
                ->withToken(config('services.pixelforge.api_key'))
                ->withHeader('Idempotency-Key', $idempotencyKey)
                ->post($this->baseUrl.'/generations', $parameters);

            if (! in_array($response->status(), [429, 503], true)) {
                $response->throw();
                return $response->json();
            }

            sleep(min((int) ($response->header('Retry-After') ?: 1), 3));
        }

        throw new \RuntimeException('Pixelforge is unavailable after several retries.');
    }

    public function generation(string $id): array
    {
        return Http::acceptJson()
            ->withToken(config('services.pixelforge.api_key'))
            ->get($this->baseUrl.'/generations/'.$id)
            ->throw()
            ->json();
    }

    public function usage(string $startDate, string $endDate): array
    {
        return Http::acceptJson()
            ->withToken(config('services.pixelforge.api_key'))
            ->get($this->baseUrl.'/usage', [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ])
            ->throw()
            ->json();
    }
}
