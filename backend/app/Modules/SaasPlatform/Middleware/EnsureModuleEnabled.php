<?php

namespace App\Modules\SaasPlatform\Middleware;

use App\Modules\SaasPlatform\Models\TenantModule;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        $user = $request->user();
        if (! $user || ! $user->tenant_id) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $record = TenantModule::where('tenant_id', $user->tenant_id)
            ->where('module_key', $moduleKey)
            ->first();

        if ($record) {
            $enabled = $record->enabled;
        } else {
            $catalogItem = collect(config('modules.catalog', []))->firstWhere('key', $moduleKey);
            $enabled = (bool) ($catalogItem['default_enabled'] ?? false);
        }

        if (! $enabled) {
            return response()->json([
                'message' => "Module \"{$moduleKey}\" is not enabled for this hotel.",
                'module' => $moduleKey,
            ], 403);
        }

        return $next($request);
    }
}

