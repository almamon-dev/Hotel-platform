<?php

namespace App\Modules\SaasPlatform\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SaasPlatform\Models\TenantModule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $overrides = TenantModule::where('tenant_id', $tenantId)
            ->get()
            ->keyBy('module_key');

        $modules = collect(config('modules.catalog', []))->map(function (array $item) use ($overrides): array {
            $override = $overrides->get($item['key']);
            $enabled = $override ? (bool) $override->enabled : (bool) $item['default_enabled'];

            return [
                ...$item,
                'enabled' => $enabled,
                'enabled_at' => $override?->enabled_at,
            ];
        })->values();

        return response()->json([
            'modules' => $modules,
            'summary' => [
                'total' => $modules->count(),
                'enabled' => $modules->where('enabled', true)->count(),
                'disabled' => $modules->where('enabled', false)->count(),
            ],
        ]);
    }

    public function toggle(Request $request, string $moduleKey): JsonResponse
    {
        $catalogItem = collect(config('modules.catalog', []))->firstWhere('key', $moduleKey);
        if (! $catalogItem) {
            return response()->json(['message' => 'Unknown module key.'], 404);
        }

        if (in_array($moduleKey, ['pms', 'saas-platform'], true) && $request->boolean('enabled') === false) {
            return response()->json([
                'message' => "{$catalogItem['name']} is a required core module and cannot be disabled.",
            ], 422);
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $record = TenantModule::updateOrCreate(
            [
                'tenant_id' => $request->user()->tenant_id,
                'module_key' => $moduleKey,
            ],
            [
                'enabled' => $validated['enabled'],
                'enabled_at' => $validated['enabled'] ? now() : null,
            ],
        );

        return response()->json([
            'module' => [
                ...$catalogItem,
                'enabled' => (bool) $record->enabled,
                'enabled_at' => $record->enabled_at,
            ],
        ]);
    }
}

