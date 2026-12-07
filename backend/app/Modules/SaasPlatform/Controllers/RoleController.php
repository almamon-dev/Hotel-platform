<?php

namespace App\Modules\SaasPlatform\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'current_role' => $request->user()->role,
            'roles' => config('roles.dashboards', []),
        ]);
    }

    public function switchRole(Request $request): JsonResponse
    {
        $validKeys = collect(config('roles.dashboards', []))->pluck('key')->all();

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in($validKeys)],
        ]);

        $user = $request->user();
        $user->update(['role' => $validated['role']]);

        $roleMeta = collect(config('roles.dashboards', []))->firstWhere('key', $validated['role']);

        return response()->json([
            'user' => $user->fresh(),
            'role' => $roleMeta,
        ]);
    }
}

