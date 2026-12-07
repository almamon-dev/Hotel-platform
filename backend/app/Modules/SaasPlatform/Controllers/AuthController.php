<?php

namespace App\Modules\SaasPlatform\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Pms\Models\Booking;
use App\Modules\Pms\Models\Room;
use App\Modules\SaasPlatform\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const RESERVED_SUBDOMAINS = [
        'www', 'api', 'admin', 'app', 'mail', 'smtp', 'ftp',
        'billing', 'support', 'help', 'status', 'docs', 'blog',
        'localhost', 'root', 'system', 'auth', 'login', 'register',
    ];

    public function checkDomain(Request $request): JsonResponse
    {
        $raw = strtolower(trim((string) $request->query('subdomain', '')));
        $normalized = preg_replace('/[^a-z0-9-]/', '', $raw) ?? '';
        $normalized = trim($normalized, '-');

        if (strlen($normalized) < 3 || strlen($normalized) > 50) {
            return response()->json([
                'subdomain' => $normalized,
                'available' => false,
                'reason' => 'Subdomain must be 3–50 lowercase letters, numbers, or hyphens.',
            ]);
        }

        if (in_array($normalized, self::RESERVED_SUBDOMAINS, true)) {
            return response()->json([
                'subdomain' => $normalized,
                'available' => false,
                'reason' => 'This subdomain is reserved.',
            ]);
        }

        $exists = Tenant::where('subdomain', $normalized)->exists();

        return response()->json([
            'subdomain' => $normalized,
            'available' => ! $exists,
            'reason' => $exists ? 'This hotel domain is already taken.' : null,
        ]);
    }

    public function resolveTenant(Request $request): JsonResponse
    {
        $domain = strtolower(trim((string) ($request->query('domain') ?? $request->header('X-Tenant-Domain', ''))));

        if ($domain === '') {
            return response()->json(['message' => 'Domain is required.'], 422);
        }

        $tenant = Tenant::where('subdomain', $domain)
            ->orWhere('custom_domain', $domain)
            ->orWhere('slug', $domain)
            ->first();

        if (! $tenant) {
            return response()->json([
                'message' => "No hotel workspace found for \"{$domain}\".",
            ], 404);
        }

        return response()->json([
            'tenant' => $tenant->only([
                'id',
                'name',
                'slug',
                'subdomain',
                'custom_domain',
                'city',
                'country',
                'currency',
                'status',
            ]),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $rawSubdomain = strtolower(trim((string) $request->input('subdomain', '')));
        if ($rawSubdomain === '' && $request->filled('hotel_name')) {
            $rawSubdomain = Str::slug((string) $request->input('hotel_name'));
        }
        $request->merge([
            'subdomain' => trim(preg_replace('/[^a-z0-9-]/', '', $rawSubdomain) ?? '', '-'),
            'custom_domain' => $request->filled('custom_domain')
                ? strtolower(trim((string) $request->input('custom_domain')))
                : null,
        ]);

        $validated = $request->validate([
            'hotel_name' => ['required', 'string', 'max:150'],
            'subdomain' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/',
                Rule::notIn(self::RESERVED_SUBDOMAINS),
                'unique:tenants,subdomain',
            ],
            'custom_domain' => [
                'nullable',
                'string',
                'max:150',
                'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/',
                'unique:tenants,custom_domain',
            ],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'size:3'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $result = DB::transaction(function () use ($validated): array {
            $tenant = Tenant::create([
                'name' => $validated['hotel_name'],
                'slug' => $validated['subdomain'],
                'subdomain' => $validated['subdomain'],
                'custom_domain' => $validated['custom_domain'] ?? null,
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'city' => $validated['city'] ?? 'Dhaka',
                'country' => $validated['country'] ?? 'Bangladesh',
                'currency' => strtoupper($validated['currency'] ?? 'USD'),
                'plan' => 'starter',
                'status' => 'active',
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => 'owner',
                'password' => $validated['password'],
            ]);

            $starterRooms = [
                ['room_number' => '101', 'type' => 'Standard', 'floor' => 1, 'capacity' => 2, 'base_rate_cents' => 9500, 'status' => 'occupied'],
                ['room_number' => '102', 'type' => 'Standard', 'floor' => 1, 'capacity' => 2, 'base_rate_cents' => 9500, 'status' => 'available'],
                ['room_number' => '201', 'type' => 'Deluxe', 'floor' => 2, 'capacity' => 2, 'base_rate_cents' => 14500, 'status' => 'occupied'],
                ['room_number' => '202', 'type' => 'Deluxe', 'floor' => 2, 'capacity' => 3, 'base_rate_cents' => 15500, 'status' => 'cleaning'],
                ['room_number' => '301', 'type' => 'Executive Suite', 'floor' => 3, 'capacity' => 4, 'base_rate_cents' => 26000, 'status' => 'available'],
                ['room_number' => '302', 'type' => 'Presidential Suite', 'floor' => 3, 'capacity' => 4, 'base_rate_cents' => 39000, 'status' => 'available'],
            ];

            $createdRooms = [];
            foreach ($starterRooms as $roomData) {
                $createdRooms[] = Room::create([
                    'tenant_id' => $tenant->id,
                    ...$roomData,
                ]);
            }

            Booking::create([
                'tenant_id' => $tenant->id,
                'room_id' => $createdRooms[0]->id,
                'guest_name' => 'Farhan Chowdhury',
                'guest_email' => 'farhan@example.com',
                'check_in' => now()->toDateString(),
                'check_out' => now()->addDays(2)->toDateString(),
                'total_cents' => 19000,
                'status' => 'checked_in',
            ]);

            Booking::create([
                'tenant_id' => $tenant->id,
                'room_id' => $createdRooms[2]->id,
                'guest_name' => 'Nadia Islam',
                'guest_email' => 'nadia@example.com',
                'check_in' => now()->toDateString(),
                'check_out' => now()->addDays(3)->toDateString(),
                'total_cents' => 43500,
                'status' => 'checked_in',
            ]);

            $token = $user->createToken('hms-web')->plainTextToken;

            return [
                'token' => $token,
                'user' => $user,
                'tenant' => $tenant,
            ];
        });

        return response()->json($result, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'subdomain' => ['nullable', 'string'],
        ]);

        $user = User::with('tenant')->where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $requestedDomain = strtolower(trim((string) ($validated['subdomain'] ?? $request->header('X-Tenant-Domain', ''))));
        if (
            $requestedDomain !== ''
            && $user->tenant
            && $user->tenant->subdomain !== $requestedDomain
            && $user->tenant->custom_domain !== $requestedDomain
        ) {
            throw ValidationException::withMessages([
                'email' => ["This account does not belong to the \"{$requestedDomain}\" hotel workspace."],
            ]);
        }

        $token = $user->createToken('hms-web')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->makeHidden('tenant'),
            'tenant' => $user->tenant,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('tenant');

        return response()->json([
            'user' => $user->makeHidden('tenant'),
            'tenant' => $user->tenant,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out successfully.']);
    }
}

