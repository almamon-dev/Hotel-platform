<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('security_blacklist')) {
            Schema::create('security_blacklist', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('full_name');
                $table->string('id_number')->nullable()->index();
                $table->string('phone')->nullable();
                $table->string('reason');
                $table->string('severity')->default('critical');
                $table->boolean('is_active')->default(true);
                $table->string('added_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('visitors')) {
            Schema::create('visitors', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('full_name');
                $table->string('phone')->nullable();
                $table->string('id_type')->default('NID');
                $table->string('id_number');
                $table->string('photo_url')->nullable();
                $table->string('company')->nullable();
                $table->boolean('is_pre_registered')->default(false);
                $table->string('qr_code')->nullable();
                $table->string('host_type')->default('guest'); // guest, staff, department
                $table->string('host_name');
                $table->string('host_room_no')->nullable();
                $table->boolean('host_approved')->default(false);
                $table->string('purpose');
                $table->string('visitor_type')->default('guest_visitor'); // guest_visitor, contractor, supplier, delivery
                $table->boolean('overnight_allowed')->default(false);
                $table->timestampTz('expected_exit_utc')->nullable();
                $table->timestampTz('check_in_utc')->nullable();
                $table->timestampTz('check_out_utc')->nullable();
                $table->string('badge_code')->nullable();
                $table->jsonb('allowed_zones')->nullable();
                $table->string('status')->default('checked_in'); // pre_registered, pending_host, checked_in, checked_out, denied_blacklist
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('access_groups')) {
            Schema::create('access_groups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('name');
                $table->string('code');
                $table->jsonb('allowed_zones')->nullable();
                $table->string('shift_window')->default('00:00-23:59 UTC');
                $table->boolean('is_restricted')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('access_devices')) {
            Schema::create('access_devices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('device_code');
                $table->string('name');
                $table->string('location');
                $table->string('zone');
                $table->string('device_type')->default('door_lock'); // door_lock, lift_controller, turnstile, fire_panel
                $table->string('vendor_adapter')->default('generic_iot'); // generic_iot, assa_abloy, salto, simplex
                $table->string('status')->default('online'); // online, offline, locked, unlocked, alarm
                $table->timestampTz('last_heartbeat_utc')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('access_logs')) {
            Schema::create('access_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('device_id')->nullable()->index();
                $table->string('actor_type')->default('staff'); // staff, guest, visitor, contractor
                $table->string('actor_name');
                $table->string('card_uid')->nullable();
                $table->string('method')->default('card'); // card, fingerprint, face, mobile_key, master_key
                $table->string('result')->default('granted'); // granted, denied, forced_open, held_open, anti_passback
                $table->string('reason')->nullable();
                $table->timestampTz('event_utc');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('key_registry')) {
            Schema::create('key_registry', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('key_code');
                $table->string('key_type')->default('physical_room'); // physical_room, master_key, sub_master, cabinet, safe_box
                $table->string('label');
                $table->string('room_or_zone');
                $table->string('status')->default('available'); // available, issued, lost
                $table->string('current_holder')->nullable();
                $table->timestampTz('issued_utc')->nullable();
                $table->timestampTz('due_utc')->nullable();
                $table->string('last_reason')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('key_logs')) {
            Schema::create('key_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->unsignedBigInteger('key_id')->index();
                $table->string('action'); // issue, return, master_use, lost_report, lock_change
                $table->string('holder_name');
                $table->string('holder_role')->nullable();
                $table->string('reason');
                $table->string('authorized_by')->nullable();
                $table->timestampTz('action_utc');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cctv_cameras')) {
            Schema::create('cctv_cameras', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('camera_code');
                $table->string('name');
                $table->string('location');
                $table->string('zone');
                $table->string('vendor_adapter')->default('hikvision');
                $table->string('status')->default('online'); // online, offline, maintenance
                $table->string('recording_status')->default('recording'); // recording, stopped, error
                $table->integer('retention_days')->default(30);
                $table->boolean('is_blind_spot_flagged')->default(false);
                $table->timestampTz('last_motion_utc')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('incidents')) {
            Schema::create('incidents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('incident_code');
                $table->string('category'); // theft, altercation, medical, fire, accident, suspicious, guest_complaint
                $table->string('severity')->default('medium'); // low, medium, high, critical
                $table->string('title');
                $table->text('description');
                $table->string('location');
                $table->string('involved_parties')->nullable();
                $table->string('witnesses')->nullable();
                $table->string('status')->default('open'); // open, investigating, resolved, closed
                $table->string('reported_by');
                $table->string('assigned_to')->nullable();
                $table->boolean('gm_escalated')->default(false);
                $table->boolean('emergency_services_called')->default(false);
                $table->text('resolution_notes')->nullable();
                $table->timestampTz('reported_utc');
                $table->timestampTz('resolved_utc')->nullable();
                $table->timestampTz('closed_utc')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('guard_posts')) {
            Schema::create('guard_posts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('post_code');
                $table->string('name');
                $table->string('location');
                $table->integer('required_guards')->default(1);
                $table->integer('active_guards')->default(1);
                $table->string('shift_name')->default('Morning');
                $table->string('status')->default('covered'); // covered, shortage
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('guards')) {
            Schema::create('guards', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('badge_no');
                $table->string('full_name');
                $table->string('phone')->nullable();
                $table->string('vendor_type')->default('in_house'); // in_house, outsourced
                $table->string('vendor_company')->nullable();
                $table->unsignedBigInteger('assigned_post_id')->nullable();
                $table->string('shift_name')->default('Morning');
                $table->date('license_expiry')->nullable();
                $table->string('equipment_issued')->nullable();
                $table->string('duty_status')->default('on_duty'); // on_duty, off_duty, patrol, break
                $table->timestampTz('last_ping_utc')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('patrol_routes')) {
            Schema::create('patrol_routes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('route_code');
                $table->string('name');
                $table->integer('frequency_minutes')->default(60);
                $table->jsonb('checkpoints_json')->nullable();
                $table->timestampTz('last_completed_utc')->nullable();
                $table->integer('missed_count')->default(0);
                $table->string('status')->default('on_schedule'); // on_schedule, missed_alert
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('alarm_events')) {
            Schema::create('alarm_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('alarm_code');
                $table->string('source_type'); // fire, intrusion, panic, door_forced, door_held, lift_trap, patrol_missed, blacklist_hit
                $table->string('severity')->default('high'); // warning, high, critical
                $table->string('location');
                $table->string('zone')->nullable();
                $table->string('vendor_adapter')->default('generic_iot');
                $table->jsonb('raw_payload')->nullable();
                $table->string('status')->default('active'); // active, acknowledged, dispatched, resolved
                $table->string('acknowledged_by')->nullable();
                $table->string('assigned_guard')->nullable();
                $table->text('resolution_note')->nullable();
                $table->timestampTz('triggered_utc');
                $table->timestampTz('resolved_utc')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('emergency_procedures')) {
            Schema::create('emergency_procedures', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('emergency_type'); // fire, earthquake, flood, medical, threat, lost_child
                $table->string('title');
                $table->jsonb('steps_json')->nullable();
                $table->string('assembly_point');
                $table->string('floor_warden')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('safety_equipment')) {
            Schema::create('safety_equipment', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('equip_code');
                $table->string('equip_type'); // extinguisher, hose, sprinkler, exit_sign, aed
                $table->string('location');
                $table->date('last_inspected')->nullable();
                $table->date('next_due')->nullable();
                $table->string('status')->default('ok'); // ok, due_soon, failed
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('property_parking_logs')) {
            Schema::create('property_parking_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('record_type'); // lost_found, property_pass, parking_valet, bag_check
                $table->string('reference_code');
                $table->string('subject_name');
                $table->string('item_or_plate');
                $table->string('location_or_slot')->nullable();
                $table->string('status')->default('open'); // open, returned, parked, exited, cleared
                $table->text('notes')->nullable();
                $table->timestampTz('logged_utc');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('security_audit_logs')) {
            Schema::create('security_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->index();
                $table->string('actor');
                $table->string('role')->nullable();
                $table->string('action');
                $table->string('target_type');
                $table->string('target_id')->nullable();
                $table->text('details')->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('security_audit_logs');
        Schema::dropIfExists('property_parking_logs');
        Schema::dropIfExists('safety_equipment');
        Schema::dropIfExists('emergency_procedures');
        Schema::dropIfExists('alarm_events');
        Schema::dropIfExists('patrol_routes');
        Schema::dropIfExists('guards');
        Schema::dropIfExists('guard_posts');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('cctv_cameras');
        Schema::dropIfExists('key_logs');
        Schema::dropIfExists('key_registry');
        Schema::dropIfExists('access_logs');
        Schema::dropIfExists('access_devices');
        Schema::dropIfExists('access_groups');
        Schema::dropIfExists('visitors');
        Schema::dropIfExists('security_blacklist');
    }
};

