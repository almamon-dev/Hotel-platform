<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Companies (Corporate accounts & City Ledger)
        if (! Schema::hasTable('companies')) {
            Schema::create('companies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('code', 40)->nullable();
                $table->string('contact_person', 120)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('phone', 40)->nullable();
                $table->decimal('corporate_discount_pct', 5, 2)->default(10.00);
                $table->unsignedBigInteger('credit_limit_cents')->default(50000000);
                $table->bigInteger('city_ledger_balance_cents')->default(0);
                $table->string('status', 24)->default('active');
                $table->timestamps();
            });
        }

        // 2. Guests
        if (! Schema::hasTable('guests')) {
            Schema::create('guests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->string('full_name', 150);
                $table->string('email', 150)->nullable()->index();
                $table->string('phone', 40)->nullable()->index();
                $table->string('nationality', 64)->default('Bangladeshi');
                $table->string('id_type', 32)->default('passport'); // passport, nid, driving_license
                $table->string('id_number', 64)->nullable()->index();
                $table->date('date_of_birth')->nullable();
                $table->date('anniversary_date')->nullable();
                $table->string('vip_tier', 24)->default('regular'); // regular, vip, vvip
                $table->string('loyalty_tier', 32)->default('Silver');
                $table->unsignedInteger('loyalty_points')->default(0);
                $table->boolean('is_blacklisted')->default(false);
                $table->string('blacklist_reason')->nullable();
                $table->string('allergies')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('marketing_consent')->default(true);
                $table->unsignedInteger('total_stays')->default(0);
                $table->unsignedBigInteger('lifetime_spend_cents')->default(0);
                $table->timestamps();
            });
        }

        // 3. Guest Documents
        if (! Schema::hasTable('guest_documents')) {
            Schema::create('guest_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
                $table->string('doc_type', 32); // passport, nid, visa
                $table->string('doc_number', 64);
                $table->string('issuing_country', 64)->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('file_url')->nullable();
                $table->boolean('verified')->default(false);
                $table->timestamps();
            });
        }

        // 4. Guest Preferences
        if (! Schema::hasTable('guest_preferences')) {
            Schema::create('guest_preferences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
                $table->string('category', 48); // pillow, floor, dietary, room_temp, newspaper
                $table->string('preference_value', 160);
                $table->timestamps();
            });
        }

        // 5. Rate Plans
        if (! Schema::hasTable('rate_plans')) {
            Schema::create('rate_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 32);
                $table->string('name', 120);
                $table->string('meal_plan', 32)->default('BB'); // RO, BB, HB, FB, AI
                $table->decimal('discount_pct', 5, 2)->default(0);
                $table->string('cancellation_policy', 160)->default('Free cancellation 24h before arrival');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 6. Rates
        if (! Schema::hasTable('rates')) {
            Schema::create('rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('rate_plan_id')->index();
                $table->string('room_type', 64);
                $table->date('rate_date');
                $table->unsignedBigInteger('nightly_rate_cents');
                $table->timestamps();
            });
        }

        // 7. Group Blocks
        if (! Schema::hasTable('group_blocks')) {
            Schema::create('group_blocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('block_code', 32);
                $table->string('name', 150);
                $table->date('start_date');
                $table->date('end_date');
                $table->date('cutoff_date');
                $table->unsignedInteger('rooms_allotted')->default(10);
                $table->unsignedInteger('rooms_picked_up')->default(0);
                $table->string('status', 24)->default('definite'); // tentative, definite, released, cancelled
                $table->timestamps();
            });
        }

        // 8. Rooming Lists
        if (! Schema::hasTable('rooming_lists')) {
            Schema::create('rooming_lists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('group_block_id')->constrained('group_blocks')->cascadeOnDelete();
                $table->string('guest_name', 150);
                $table->string('room_type', 64);
                $table->unsignedBigInteger('room_id')->nullable();
                $table->string('status', 24)->default('pending');
                $table->timestamps();
            });
        }

        // 9. Reservations (Enterprise PMS Core with optimistic locking `version`)
        if (! Schema::hasTable('reservations')) {
            Schema::create('reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('property_id')->nullable()->index();
                $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('group_block_id')->nullable();
                $table->unsignedBigInteger('room_id')->nullable()->index();
                $table->string('confirmation_no', 32)->index();
                $table->string('room_type', 64)->default('Deluxe King');
                $table->string('rate_plan_code', 32)->default('BAR');
                $table->date('check_in_date')->index();
                $table->date('check_out_date')->index();
                $table->unsignedTinyInteger('adults')->default(2);
                $table->unsignedTinyInteger('children')->default(0);
                $table->unsignedBigInteger('nightly_rate_cents')->default(0);
                $table->unsignedBigInteger('tax_cents')->default(0);
                $table->unsignedBigInteger('total_cents')->default(0);
                $table->unsignedBigInteger('deposit_required_cents')->default(0);
                $table->unsignedBigInteger('deposit_paid_cents')->default(0);
                $table->string('source', 48)->default('Direct Web'); // Direct Web, Walk-In, Booking.com, Corporate, Agent
                $table->string('status', 24)->default('confirmed')->index(); // hold, confirmed, checked_in, checked_out, cancelled, no_show
                $table->boolean('is_walk_in')->default(false);
                $table->boolean('is_pre_checked_in')->default(false);
                $table->boolean('early_check_in_req')->default(false);
                $table->boolean('late_check_out_req')->default(false);
                $table->boolean('do_not_disturb')->default(false);
                $table->string('eta', 16)->nullable();
                $table->text('special_requests')->nullable();
                $table->unsignedInteger('version')->default(1); // Optimistic concurrency control
                $table->timestamps();
            });
        }

        // 10. Reservation Rooms (Multi-room support)
        if (! Schema::hasTable('reservation_rooms')) {
            Schema::create('reservation_rooms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->nullable();
                $table->string('room_type', 64);
                $table->unsignedBigInteger('nightly_rate_cents')->default(0);
                $table->timestamps();
            });
        }

        // 11. Reservation Guests (Sharer / Accompanying guests)
        if (! Schema::hasTable('reservation_guests')) {
            Schema::create('reservation_guests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
                $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
            });
        }

        // 12. Reservation Holds (Temporary inventory locks)
        if (! Schema::hasTable('reservation_holds')) {
            Schema::create('reservation_holds', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('reservation_id')->nullable();
                $table->unsignedBigInteger('room_id')->nullable();
                $table->timestamp('expires_at');
                $table->string('status', 24)->default('active');
                $table->timestamps();
            });
        }

        // 13. Room Status History
        if (! Schema::hasTable('room_status_history')) {
            Schema::create('room_status_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->index();
                $table->string('from_status', 32)->nullable();
                $table->string('to_status', 32);
                $table->string('changed_by', 120);
                $table->string('reason')->nullable();
                $table->timestamps();
            });
        }

        // 14. Room Blocks (OOO / OOS / VIP hold / Maintenance)
        if (! Schema::hasTable('room_blocks')) {
            Schema::create('room_blocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->index();
                $table->string('block_type', 24)->default('ooo'); // ooo, oos, vip_hold, group
                $table->date('start_date');
                $table->date('end_date');
                $table->string('reason');
                $table->string('created_by', 120)->nullable();
                $table->timestamps();
            });
        }

        // 15. Check-Ins
        if (! Schema::hasTable('check_ins')) {
            Schema::create('check_ins', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
                $table->unsignedBigInteger('room_id')->nullable();
                $table->string('checked_in_by', 120);
                $table->boolean('id_verified')->default(true);
                $table->boolean('supervisor_override')->default(false);
                $table->string('override_reason')->nullable();
                $table->timestamp('checked_in_at');
                $table->timestamps();
            });
        }

        // 16. Check-Outs
        if (! Schema::hasTable('check_outs')) {
            Schema::create('check_outs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
                $table->string('checked_out_by', 120);
                $table->boolean('is_express')->default(false);
                $table->boolean('settled_to_city_ledger')->default(false);
                $table->unsignedBigInteger('final_balance_cents')->default(0);
                $table->timestamp('checked_out_at');
                $table->timestamps();
            });
        }

        // 17. Registration Cards (Digital Signature)
        if (! Schema::hasTable('registration_cards')) {
            Schema::create('registration_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
                $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
                $table->string('id_document_number', 64);
                $table->string('signature_name', 120);
                $table->timestamp('signed_at');
                $table->timestamps();
            });
        }

        // 18. Folios
        if (! Schema::hasTable('folios')) {
            Schema::create('folios', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
                $table->foreignId('guest_id')->constrained('guests')->cascadeOnDelete();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('folio_number', 32)->index();
                $table->string('folio_type', 24)->default('guest'); // guest, master, city_ledger
                $table->string('currency', 8)->default('BDT');
                $table->unsignedBigInteger('total_charges_cents')->default(0);
                $table->unsignedBigInteger('total_payments_cents')->default(0);
                $table->bigInteger('balance_cents')->default(0);
                $table->string('status', 24)->default('open'); // open, settled, city_ledger, closed
                $table->timestamps();
            });
        }

        // 19. Folio Charges (Immutable — never deleted)
        if (! Schema::hasTable('folio_charges')) {
            Schema::create('folio_charges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('folio_id')->constrained('folios')->cascadeOnDelete();
                $table->string('category', 32); // room, fb, spa, laundry, minibar, transport, late_checkout, key_fee
                $table->string('description');
                $table->unsignedBigInteger('amount_cents');
                $table->unsignedBigInteger('tax_cents')->default(0);
                $table->string('posted_by', 120);
                $table->boolean('is_locked')->default(false);
                $table->timestamp('posted_at');
                $table->timestamps();
            });
        }

        // 20. Folio Payments
        if (! Schema::hasTable('folio_payments')) {
            Schema::create('folio_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('folio_id')->constrained('folios')->cascadeOnDelete();
                $table->string('method', 32); // cash, card, bkash, nagad, sslcommerz, bank_transfer, city_ledger
                $table->unsignedBigInteger('amount_cents');
                $table->string('currency', 8)->default('BDT');
                $table->string('reference_no', 64)->nullable();
                $table->string('received_by', 120);
                $table->timestamp('paid_at');
                $table->timestamps();
            });
        }

        // 21. Folio Adjustments (Reversals / Discounts with mandatory reason)
        if (! Schema::hasTable('folio_adjustments')) {
            Schema::create('folio_adjustments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('folio_id')->constrained('folios')->cascadeOnDelete();
                $table->unsignedBigInteger('folio_charge_id')->nullable();
                $table->string('adjustment_type', 24); // reversal, discount, allowance, complimentary
                $table->bigInteger('amount_cents'); // negative for credit/reversal
                $table->text('reason');
                $table->string('approved_by', 120);
                $table->timestamps();
            });
        }

        // 22. Deposits
        if (! Schema::hasTable('deposits')) {
            Schema::create('deposits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('reservation_id')->nullable();
                $table->unsignedBigInteger('guest_id')->nullable();
                $table->string('deposit_type', 24)->default('advance'); // advance, security, damage
                $table->unsignedBigInteger('amount_cents');
                $table->string('method', 32)->default('card');
                $table->string('status', 24)->default('held'); // held, applied, refunded
                $table->timestamps();
            });
        }

        // 23. Key Cards
        if (! Schema::hasTable('key_cards')) {
            Schema::create('key_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('reservation_id')->nullable()->index();
                $table->unsignedBigInteger('room_id')->nullable();
                $table->string('room_number', 24);
                $table->string('card_uid', 48);
                $table->string('key_type', 24)->default('guest'); // guest, duplicate, mobile, master, emergency
                $table->string('status', 24)->default('active'); // active, revoked, lost
                $table->timestamp('valid_until')->nullable();
                $table->string('issued_by', 120);
                $table->timestamps();
            });
        }

        // 24. Guest Requests
        if (! Schema::hasTable('guest_requests')) {
            Schema::create('guest_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('reservation_id')->nullable();
                $table->string('room_number', 24);
                $table->string('guest_name', 120);
                $table->string('category', 48); // housekeeping, concierge, transport, maintenance, f_and_b, doctor
                $table->string('details');
                $table->string('assigned_department', 48);
                $table->string('priority', 24)->default('normal');
                $table->string('status', 24)->default('open'); // open, in_progress, completed
                $table->unsignedInteger('sla_minutes')->default(30);
                $table->timestamps();
            });
        }

        // 25. Complaints
        if (! Schema::hasTable('complaints')) {
            Schema::create('complaints', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('reservation_id')->nullable();
                $table->string('room_number', 24);
                $table->string('guest_name', 120);
                $table->string('category', 48);
                $table->string('severity', 24)->default('high'); // low, medium, high, critical
                $table->text('description');
                $table->string('compensation_offered')->nullable();
                $table->string('status', 24)->default('open'); // open, escalated, resolved
                $table->unsignedInteger('sla_minutes')->default(45);
                $table->timestamps();
            });
        }

        // 26. Messages (Unified Guest Inbox: WhatsApp, SMS, Email, In-App)
        if (! Schema::hasTable('messages')) {
            Schema::create('messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('guest_id')->nullable();
                $table->string('guest_name', 120);
                $table->string('channel', 24)->default('whatsapp'); // whatsapp, sms, email, in_app
                $table->string('direction', 16)->default('outbound'); // inbound, outbound
                $table->text('body');
                $table->string('status', 24)->default('sent');
                $table->timestamps();
            });
        }

        // 27. Cashier Shifts
        if (! Schema::hasTable('cashier_shifts')) {
            Schema::create('cashier_shifts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('cashier_name', 120);
                $table->string('shift_name', 32)->default('Morning Shift'); // Morning, Evening, Night
                $table->unsignedBigInteger('opening_float_cents')->default(5000000);
                $table->unsignedBigInteger('cash_collected_cents')->default(0);
                $table->unsignedBigInteger('card_collected_cents')->default(0);
                $table->unsignedBigInteger('mobile_collected_cents')->default(0);
                $table->unsignedBigInteger('closing_counted_cents')->nullable();
                $table->bigInteger('variance_cents')->default(0);
                $table->text('handover_notes')->nullable();
                $table->string('status', 24)->default('open'); // open, closed
                $table->timestamp('opened_at');
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }

        // 28. Cash Drawers
        if (! Schema::hasTable('cash_drawers')) {
            Schema::create('cash_drawers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('cashier_shift_id')->constrained('cashier_shifts')->cascadeOnDelete();
                $table->string('entry_type', 24); // float, cash_in, cash_out, drop
                $table->unsignedBigInteger('amount_cents');
                $table->string('note')->nullable();
                $table->timestamps();
            });
        }

        // 29. Waitlist
        if (! Schema::hasTable('waitlist')) {
            Schema::create('waitlist', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('guest_name', 120);
                $table->string('phone', 40);
                $table->string('room_type', 64);
                $table->date('check_in_date');
                $table->date('check_out_date');
                $table->string('priority', 24)->default('normal');
                $table->string('status', 24)->default('waiting'); // waiting, notified, converted
                $table->timestamps();
            });
        }

        // 30. Walk-Guest Relocations (Overbooking Workflow)
        if (! Schema::hasTable('walk_guest_relocations')) {
            Schema::create('walk_guest_relocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('reservation_id')->nullable();
                $table->string('guest_name', 120);
                $table->string('partner_hotel_name', 150);
                $table->string('compensation_details');
                $table->date('return_date')->nullable();
                $table->string('status', 24)->default('arranged');
                $table->timestamps();
            });
        }

        // 31. Lost & Found Items
        if (! Schema::hasTable('lost_found_items')) {
            Schema::create('lost_found_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('item_name', 150);
                $table->string('found_location', 100);
                $table->string('found_by', 120);
                $table->string('guest_name', 120)->nullable();
                $table->string('status', 24)->default('stored'); // stored, guest_notified, returned
                $table->timestamps();
            });
        }

        // 32. Wake-Up Calls
        if (! Schema::hasTable('wake_up_calls')) {
            Schema::create('wake_up_calls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('room_number', 24);
                $table->string('guest_name', 120);
                $table->timestamp('scheduled_at');
                $table->string('status', 24)->default('scheduled'); // scheduled, completed, missed
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'wake_up_calls', 'lost_found_items', 'walk_guest_relocations', 'waitlist',
            'cash_drawers', 'cashier_shifts', 'messages', 'complaints', 'guest_requests',
            'key_cards', 'deposits', 'folio_adjustments', 'folio_payments', 'folio_charges',
            'folios', 'registration_cards', 'check_outs', 'check_ins', 'room_blocks',
            'room_status_history', 'reservation_holds', 'reservation_guests',
            'reservation_rooms', 'reservations', 'rooming_lists', 'group_blocks',
            'rates', 'rate_plans', 'guest_preferences', 'guest_documents', 'guests', 'companies',
        ];
        foreach ($tables as $t) {
            Schema::dropIfExists($t);
        }
    }
};

