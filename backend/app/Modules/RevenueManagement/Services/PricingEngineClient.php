<?php

namespace App\Modules\RevenueManagement\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class PricingEngineClient
{
    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.pricing_engine.url'))
            ->acceptJson()
            ->timeout(5);
    }

    public function health(): array
    {
        return $this->client()->get('/health')->throw()->json();
    }

    public function quote(array $payload): array
    {
        return $this->client()->post('/v1/pricing/quote', $payload)->throw()->json();
    }

    public function acquireLock(array $payload): array
    {
        return $this->client()->post('/v1/locks/acquire', $payload)->throw()->json();
    }

    public function releaseLock(string $lockKey, string $lockToken): array
    {
        return $this->client()->post('/v1/locks/release', [
            'lock_key' => $lockKey,
            'lock_token' => $lockToken,
        ])->throw()->json();
    }
}

