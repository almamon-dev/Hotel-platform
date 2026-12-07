<?php

namespace App\Modules\SecuritySmartBuilding\Services;

/**
 * Vendor-agnostic Hardware Adapter layer.
 * Normalizes vendor-specific payloads (Assa Abloy, Salto, Hikvision, Simplex, Generic IoT)
 * into canonical security events so core logic stays decoupled from hardware protocols.
 */
class HardwareEventAdapter
{
    public static function normalize(string $vendorAdapter, array $payload): array
    {
        $vendor = strtolower(trim($vendorAdapter ?: 'generic_iot'));

        return match ($vendor) {
            'assa_abloy', 'salto' => [
                'vendor_adapter' => $vendor,
                'category' => ($payload['door_alarm'] ?? false) ? 'alarm' : 'access',
                'event_type' => (string) ($payload['event_type'] ?? $payload['lock_event'] ?? 'granted'),
                'severity' => (string) ($payload['severity'] ?? (in_array($payload['event_type'] ?? '', ['door_forced', 'door_held'], true) ? 'high' : 'warning')),
                'location' => (string) ($payload['door_name'] ?? $payload['location'] ?? 'Unknown Door'),
                'zone' => (string) ($payload['zone'] ?? 'Guest Wing'),
                'actor_name' => (string) ($payload['card_holder'] ?? $payload['actor_name'] ?? 'Unknown'),
                'card_uid' => $payload['credential_id'] ?? $payload['card_uid'] ?? null,
                'method' => (string) ($payload['credential_type'] ?? 'card'),
                'raw_payload' => $payload,
            ],
            'simplex' => [
                'vendor_adapter' => 'simplex',
                'category' => 'alarm',
                'event_type' => (string) ($payload['panel_signal'] ?? 'fire'),
                'severity' => 'critical',
                'location' => (string) ($payload['loop_location'] ?? $payload['location'] ?? 'Fire Zone 1'),
                'zone' => (string) ($payload['zone'] ?? 'Life Safety'),
                'actor_name' => 'Fire Panel',
                'card_uid' => null,
                'method' => 'iot_panel',
                'raw_payload' => $payload,
            ],
            'hikvision' => [
                'vendor_adapter' => 'hikvision',
                'category' => 'alarm',
                'event_type' => (string) ($payload['analytics_type'] ?? 'intrusion'),
                'severity' => (string) ($payload['severity'] ?? 'high'),
                'location' => (string) ($payload['camera_name'] ?? $payload['location'] ?? 'Perimeter'),
                'zone' => (string) ($payload['zone'] ?? 'Surveillance'),
                'actor_name' => (string) ($payload['detected_subject'] ?? 'Analytics Engine'),
                'card_uid' => null,
                'method' => 'cctv_analytics',
                'raw_payload' => $payload,
            ],
            default => [
                'vendor_adapter' => $vendor,
                'category' => (string) ($payload['category'] ?? 'alarm'),
                'event_type' => (string) ($payload['event_type'] ?? 'panic'),
                'severity' => (string) ($payload['severity'] ?? 'high'),
                'location' => (string) ($payload['location'] ?? 'Main Lobby'),
                'zone' => (string) ($payload['zone'] ?? 'General'),
                'actor_name' => (string) ($payload['actor_name'] ?? 'System'),
                'card_uid' => $payload['card_uid'] ?? null,
                'method' => (string) ($payload['method'] ?? 'iot'),
                'raw_payload' => $payload,
            ],
        };
    }
}

