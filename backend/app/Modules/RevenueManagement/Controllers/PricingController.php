<?php

namespace App\Modules\RevenueManagement\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\RevenueManagement\Services\PricingEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class PricingController extends Controller
{
    public function __construct(private readonly PricingEngineClient $engine) {}

    public function status(): JsonResponse
    {
        try {
            $engineHealth = $this->engine->health();
        } catch (Throwable $e) {
            $engineHealth = [
                'status' => 'unreachable',
                'error' => $e->getMessage(),
            ];
        }

        return response()->json([
            'api' => 'ok',
            'pricing_engine' => $engineHealth,
        ]);
    }

    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'string'],
            'check_in' => ['required', 'date_format:Y-m-d'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:10'],
            'base_rate_cents' => ['required', 'integer', 'min:100'],
            'occupancy_rate' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        return response()->json($this->engine->quote($validated));
    }
}

