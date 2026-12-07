<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Restaurant / Bar Tables (Floor Plan)
        if (! Schema::hasTable('fb_tables')) {
            Schema::create('fb_tables', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('outlet_id')->nullable()->index();
                $table->string('outlet_name', 100)->default('The Grand Buffet');
                $table->string('table_no', 24);
                $table->string('section', 48)->default('Main Hall');
                $table->unsignedTinyInteger('capacity')->default(4);
                $table->string('status', 24)->default('available'); // available, occupied, bill_requested, reserved, cleaning
                $table->string('waiter_name', 100)->nullable();
                $table->unsignedBigInteger('current_order_id')->nullable();
                $table->timestamp('seated_at')->nullable();
                $table->timestamps();
            });
        }

        // 2. Menu Categories (with Kitchen Station routing)
        if (! Schema::hasTable('fb_menu_categories')) {
            Schema::create('fb_menu_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('station', 32)->default('grill'); // grill, cold, pastry, bar
                $table->unsignedTinyInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        // 3. Menu Items (with Food Cost, Stock, Auto-86 & Menu Engineering class)
        if (! Schema::hasTable('fb_menu_items')) {
            Schema::create('fb_menu_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('fb_menu_categories')->cascadeOnDelete();
                $table->string('sku', 32);
                $table->string('name', 140);
                $table->string('station', 32)->default('grill');
                $table->unsignedBigInteger('price_cents');
                $table->unsignedBigInteger('cost_cents')->default(0);
                $table->boolean('is_alcohol')->default(false);
                $table->boolean('is_veg')->default(false);
                $table->boolean('is_halal')->default(true);
                $table->string('allergens', 120)->nullable();
                $table->unsignedInteger('stock_qty')->default(50);
                $table->boolean('is_86')->default(false);
                $table->string('engineering_class', 24)->default('star'); // star, plowhorse, puzzle, dog
                $table->unsignedInteger('sold_today')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. Recipes & Sub-Recipes
        if (! Schema::hasTable('fb_recipes')) {
            Schema::create('fb_recipes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('menu_item_id')->constrained('fb_menu_items')->cascadeOnDelete();
                $table->string('ingredient_name', 120);
                $table->decimal('qty_per_serving', 8, 2);
                $table->string('unit', 24)->default('g');
                $table->unsignedBigInteger('cost_per_serving_cents')->default(0);
                $table->decimal('yield_pct', 5, 2)->default(95.00);
                $table->timestamps();
            });
        }

        // 5. POS Orders (Dine-in, Room Service, Takeaway, Bar Tab)
        if (! Schema::hasTable('fb_orders')) {
            Schema::create('fb_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('outlet_name', 100)->default('The Grand Buffet');
                $table->string('order_no', 32)->index();
                $table->string('order_type', 24)->default('dine_in'); // dine_in, room_service, takeaway, bar_tab
                $table->unsignedBigInteger('table_id')->nullable();
                $table->string('table_no', 24)->nullable();
                $table->string('room_number', 24)->nullable();
                $table->string('guest_name', 120)->nullable();
                $table->unsignedTinyInteger('covers')->default(2);
                $table->string('waiter_name', 100)->default('POS Cashier');
                $table->unsignedBigInteger('subtotal_cents')->default(0);
                $table->unsignedBigInteger('service_charge_cents')->default(0);
                $table->unsignedBigInteger('vat_cents')->default(0);
                $table->unsignedBigInteger('discount_cents')->default(0);
                $table->unsignedBigInteger('total_cents')->default(0);
                $table->string('status', 24)->default('kot_sent')->index(); // open, kot_sent, ready, billed, paid, voided
                $table->boolean('is_offline_synced')->default(false);
                $table->timestamps();
            });
        }

        // 6. Order Items & KDS Tickets
        if (! Schema::hasTable('fb_order_items')) {
            Schema::create('fb_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('fb_orders')->cascadeOnDelete();
                $table->unsignedBigInteger('menu_item_id')->nullable();
                $table->string('item_name', 140);
                $table->string('station', 32)->default('grill');
                $table->string('course', 24)->default('main'); // starter, main, dessert, drink
                $table->unsignedTinyInteger('quantity')->default(1);
                $table->unsignedBigInteger('unit_price_cents');
                $table->string('modifiers', 160)->nullable();
                $table->string('notes', 200)->nullable();
                $table->string('kds_status', 24)->default('new')->index(); // new, preparing, ready, served, voided
                $table->string('void_reason')->nullable();
                $table->string('voided_by', 100)->nullable();
                $table->timestamp('sent_to_kitchen_at')->nullable();
                $table->timestamp('ready_at')->nullable();
                $table->unsignedInteger('prep_minutes')->nullable();
                $table->timestamps();
            });
        }

        // 7. Sequential Immutable POS Bills
        if (! Schema::hasTable('fb_bills')) {
            Schema::create('fb_bills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('fb_orders')->cascadeOnDelete();
                $table->string('bill_no', 32)->index();
                $table->unsignedBigInteger('subtotal_cents')->default(0);
                $table->unsignedBigInteger('service_charge_cents')->default(0);
                $table->unsignedBigInteger('vat_cents')->default(0);
                $table->unsignedBigInteger('discount_cents')->default(0);
                $table->unsignedBigInteger('tip_cents')->default(0);
                $table->unsignedBigInteger('total_cents')->default(0);
                $table->string('payment_method', 32); // cash, card, bkash, nagad, room_charge, voucher
                $table->string('room_number', 24)->nullable();
                $table->string('status', 24)->default('paid'); // paid, refunded
                $table->string('cashier_name', 100);
                $table->timestamp('issued_at');
                $table->timestamps();
            });
        }

        // 8. Table Reservations
        if (! Schema::hasTable('fb_table_reservations')) {
            Schema::create('fb_table_reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('outlet_name', 100)->default('The Grand Buffet');
                $table->string('guest_name', 120);
                $table->string('phone', 40);
                $table->unsignedTinyInteger('party_size')->default(2);
                $table->timestamp('reserved_for');
                $table->string('table_no', 24)->nullable();
                $table->boolean('is_hotel_guest')->default(false);
                $table->string('vip_tier', 24)->default('regular');
                $table->string('special_requests')->nullable();
                $table->string('status', 24)->default('confirmed'); // confirmed, seated, no_show, cancelled
                $table->timestamps();
            });
        }

        // 9. Kitchen Wastage Logs
        if (! Schema::hasTable('fb_wastage_logs')) {
            Schema::create('fb_wastage_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('outlet_name', 100)->default('Main Kitchen');
                $table->string('item_name', 140);
                $table->decimal('quantity', 8, 2);
                $table->string('unit', 24)->default('portion');
                $table->string('reason', 48); // spoiled, wrong_order, guest_return, expired
                $table->unsignedBigInteger('cost_cents')->default(0);
                $table->string('recorded_by', 100);
                $table->timestamps();
            });
        }

        // 10. Bar Tabs
        if (! Schema::hasTable('fb_bar_tabs')) {
            Schema::create('fb_bar_tabs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('tab_code', 32);
                $table->string('guest_name', 120);
                $table->string('room_number', 24)->nullable();
                $table->boolean('age_verified')->default(true);
                $table->unsignedBigInteger('card_hold_cents')->default(0);
                $table->unsignedBigInteger('total_cents')->default(0);
                $table->string('status', 24)->default('open'); // open, closed
                $table->timestamps();
            });
        }

        // 11. POS Cashier Shifts (X-Report / Z-Report)
        if (! Schema::hasTable('fb_shift_reports')) {
            Schema::create('fb_shift_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('outlet_name', 100)->default('All F&B Outlets');
                $table->string('cashier_name', 120);
                $table->string('report_type', 8)->default('X'); // X (mid-shift), Z (closed)
                $table->unsignedBigInteger('opening_float_cents')->default(2000000);
                $table->unsignedBigInteger('cash_cents')->default(0);
                $table->unsignedBigInteger('card_cents')->default(0);
                $table->unsignedBigInteger('mfs_cents')->default(0);
                $table->unsignedBigInteger('room_charge_cents')->default(0);
                $table->unsignedBigInteger('void_cents')->default(0);
                $table->unsignedBigInteger('discount_cents')->default(0);
                $table->bigInteger('variance_cents')->default(0);
                $table->string('status', 24)->default('open'); // open, closed
                $table->timestamp('opened_at');
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'fb_shift_reports', 'fb_bar_tabs', 'fb_wastage_logs', 'fb_table_reservations',
            'fb_bills', 'fb_order_items', 'fb_orders', 'fb_recipes', 'fb_menu_items',
            'fb_menu_categories', 'fb_tables',
        ];
        foreach ($tables as $t) {
            Schema::dropIfExists($t);
        }
    }
};

