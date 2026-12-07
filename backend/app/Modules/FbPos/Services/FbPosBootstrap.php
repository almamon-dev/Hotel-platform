<?php

namespace App\Modules\FbPos\Services;

use App\Modules\FrontDesk\Services\FrontDeskBootstrap;
use Illuminate\Support\Facades\DB;

class FbPosBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        // Ensure Front Desk checked-in rooms & folios exist so Room Charge posts live
        FrontDeskBootstrap::ensureInitialized($tenantId);

        if (DB::table('fb_tables')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        $now = now();

        // 1. Tables Floor Plan across outlets
        $tables = [
            ['The Grand Buffet', 'T-01', 'Main Hall', 4, 'occupied', 'Sajib Hasan'],
            ['The Grand Buffet', 'T-02', 'Main Hall', 2, 'available', 'Sajib Hasan'],
            ['The Grand Buffet', 'T-03', 'Window View', 6, 'bill_requested', 'Farhan Kabir'],
            ['The Grand Buffet', 'T-04', 'VIP Alcove', 8, 'reserved', 'Farhan Kabir'],
            ['The Grand Buffet', 'T-05', 'Main Hall', 4, 'cleaning', 'Sajib Hasan'],
            ['Sky Lounge Bar', 'B-01', 'Rooftop Terrace', 4, 'occupied', 'Imran Hossain'],
            ['Sky Lounge Bar', 'B-02', 'Bar Counter', 2, 'available', 'Imran Hossain'],
            ['Sky Lounge Bar', 'B-03', 'VIP Cabana', 6, 'available', 'Imran Hossain'],
            ['Aurelia Café', 'C-01', 'Atrium', 2, 'available', 'Nusrat Jahan'],
            ['Aurelia Café', 'C-02', 'Atrium', 4, 'available', 'Nusrat Jahan'],
        ];
        $tableIds = [];
        foreach ($tables as $t) {
            $tid = DB::table('fb_tables')->insertGetId([
                'tenant_id' => $tenantId,
                'outlet_name' => $t[0],
                'table_no' => $t[1],
                'section' => $t[2],
                'capacity' => $t[3],
                'status' => $t[4],
                'waiter_name' => $t[5],
                'seated_at' => in_array($t[4], ['occupied', 'bill_requested'], true) ? $now->copy()->subMinutes(42) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $tableIds[$t[1]] = $tid;
        }

        // 2. Menu Categories
        $catSeeds = [
            ['Grill & Mains', 'grill', 1],
            ['Starters & Salads', 'cold', 2],
            ['Desserts & Bakery', 'pastry', 3],
            ['Cocktails & Beverages', 'bar', 4],
        ];
        $catIds = [];
        foreach ($catSeeds as $c) {
            $catIds[$c[1]] = DB::table('fb_menu_categories')->insertGetId([
                'tenant_id' => $tenantId,
                'name' => $c[0],
                'station' => $c[1],
                'sort_order' => $c[2],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 3. Menu Items (with Food Cost, Stock, Auto-86 & Menu Engineering class)
        $itemSeeds = [
            ['grill', 'MN-01', 'Norwegian Grilled Salmon Fillet', 285000, 92000, false, false, true, 'Fish', 18, false, 'star', 24],
            ['grill', 'MN-02', 'Australian Wagyu Ribeye 300g', 460000, 148000, false, false, true, null, 8, false, 'star', 19],
            ['grill', 'MN-03', 'Dhakaiya Kacchi Biryani Platter', 165000, 44000, false, false, true, 'Dairy, Nuts', 35, false, 'plowhorse', 42],
            ['grill', 'MN-04', 'Truffle Wild Mushroom Risotto', 185000, 52000, false, true, true, 'Dairy', 14, false, 'puzzle', 9],
            ['cold', 'ST-01', 'Classic Caesar Salad w/ Smoked Chicken', 115000, 29000, false, false, true, 'Dairy, Gluten', 28, false, 'plowhorse', 31],
            ['cold', 'ST-02', 'Hokkaido Scallop Carpaccio', 210000, 88000, false, false, true, 'Shellfish', 0, true, 'dog', 3],
            ['pastry', 'DS-01', 'Belgian Dark Chocolate Lava Cake', 95000, 22000, false, true, true, 'Gluten, Egg, Dairy', 22, false, 'star', 27],
            ['pastry', 'DS-02', 'Saffron Pistachio Crème Brûlée', 88000, 24000, false, true, true, 'Dairy, Nuts', 16, false, 'puzzle', 11],
            ['bar', 'BR-01', 'Aurelia Smoked Old Fashioned (21+)', 145000, 34000, true, true, false, null, 40, false, 'star', 22],
            ['bar', 'BR-02', 'Mango Passion Zero-Proof Mojito', 65000, 14000, false, true, true, null, 60, false, 'plowhorse', 38],
            ['bar', 'BR-03', 'Single Origin Espresso Martini (21+)', 135000, 31000, true, true, false, null, 25, false, 'star', 15],
            ['bar', 'BR-04', 'Artisanal Iced Caramel Latte', 55000, 12000, false, true, true, 'Dairy', 50, false, 'plowhorse', 29],
        ];
        $itemIds = [];
        foreach ($itemSeeds as $it) {
            $iid = DB::table('fb_menu_items')->insertGetId([
                'tenant_id' => $tenantId,
                'category_id' => $catIds[$it[0]],
                'sku' => $it[1],
                'name' => $it[2],
                'station' => $it[0],
                'price_cents' => $it[3],
                'cost_cents' => $it[4],
                'is_alcohol' => $it[5],
                'is_veg' => $it[6],
                'is_halal' => $it[7],
                'allergens' => $it[8],
                'stock_qty' => $it[9],
                'is_86' => $it[10],
                'engineering_class' => $it[11],
                'sold_today' => $it[12],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $itemIds[$it[1]] = $iid;
        }

        // 4. Sample Recipes
        DB::table('fb_recipes')->insert([
            ['tenant_id' => $tenantId, 'menu_item_id' => $itemIds['MN-01'], 'ingredient_name' => 'Atlantic Salmon Fillet (Fresh)', 'qty_per_serving' => 220, 'unit' => 'g', 'cost_per_serving_cents' => 76000, 'yield_pct' => 92, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tenantId, 'menu_item_id' => $itemIds['MN-01'], 'ingredient_name' => 'Lemon Herb Butter Sub-Recipe', 'qty_per_serving' => 40, 'unit' => 'g', 'cost_per_serving_cents' => 16000, 'yield_pct' => 98, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tenantId, 'menu_item_id' => $itemIds['MN-02'], 'ingredient_name' => 'Wagyu Ribeye MB6+', 'qty_per_serving' => 300, 'unit' => 'g', 'cost_per_serving_cents' => 135000, 'yield_pct' => 90, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 5. Active Orders + KDS Tickets (Dine-In, Room Service, Bar Tab)
        $ord1 = DB::table('fb_orders')->insertGetId([
            'tenant_id' => $tenantId,
            'outlet_name' => 'The Grand Buffet',
            'order_no' => 'ORD-2026-301',
            'order_type' => 'dine_in',
            'table_id' => $tableIds['T-01'],
            'table_no' => 'T-01',
            'guest_name' => 'Table T-01 Party (4)',
            'covers' => 4,
            'waiter_name' => 'Sajib Hasan',
            'subtotal_cents' => 745000,
            'service_charge_cents' => 74500,
            'vat_cents' => 111750,
            'total_cents' => 931250,
            'status' => 'kot_sent',
            'created_at' => $now->copy()->subMinutes(18),
            'updated_at' => $now,
        ]);
        DB::table('fb_tables')->where('id', $tableIds['T-01'])->update(['current_order_id' => $ord1]);

        DB::table('fb_order_items')->insert([
            ['tenant_id' => $tenantId, 'order_id' => $ord1, 'menu_item_id' => $itemIds['MN-01'], 'item_name' => 'Norwegian Grilled Salmon Fillet', 'station' => 'grill', 'course' => 'main', 'quantity' => 1, 'unit_price_cents' => 285000, 'modifiers' => 'Medium well, extra lemon', 'notes' => 'VIP table', 'kds_status' => 'preparing', 'sent_to_kitchen_at' => $now->copy()->subMinutes(18), 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tenantId, 'order_id' => $ord1, 'menu_item_id' => $itemIds['MN-02'], 'item_name' => 'Australian Wagyu Ribeye 300g', 'station' => 'grill', 'course' => 'main', 'quantity' => 1, 'unit_price_cents' => 460000, 'modifiers' => 'Medium rare, peppercorn sauce', 'notes' => null, 'kds_status' => 'new', 'sent_to_kitchen_at' => $now->copy()->subMinutes(12), 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Room Service Order (for Checked-in Room 301)
        $ord2 = DB::table('fb_orders')->insertGetId([
            'tenant_id' => $tenantId,
            'outlet_name' => 'In-Room Dining',
            'order_no' => 'ORD-2026-302',
            'order_type' => 'room_service',
            'room_number' => '301',
            'guest_name' => 'Mr. David Chen (Room 301)',
            'covers' => 2,
            'waiter_name' => 'IRD Runner #2',
            'subtotal_cents' => 260000,
            'service_charge_cents' => 26000,
            'vat_cents' => 39000,
            'total_cents' => 325000,
            'status' => 'kot_sent',
            'created_at' => $now->copy()->subMinutes(9),
            'updated_at' => $now,
        ]);
        DB::table('fb_order_items')->insert([
            ['tenant_id' => $tenantId, 'order_id' => $ord2, 'menu_item_id' => $itemIds['MN-03'], 'item_name' => 'Dhakaiya Kacchi Biryani Platter', 'station' => 'grill', 'course' => 'main', 'quantity' => 1, 'unit_price_cents' => 165000, 'modifiers' => 'Less spicy', 'notes' => 'Deliver with extra raita', 'kds_status' => 'ready', 'sent_to_kitchen_at' => $now->copy()->subMinutes(9), 'ready_at' => $now->copy()->subMinutes(1), 'prep_minutes' => 8, 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tenantId, 'order_id' => $ord2, 'menu_item_id' => $itemIds['DS-01'], 'item_name' => 'Belgian Dark Chocolate Lava Cake', 'station' => 'pastry', 'course' => 'dessert', 'quantity' => 1, 'unit_price_cents' => 95000, 'modifiers' => 'Warm w/ vanilla gelato', 'notes' => null, 'kds_status' => 'preparing', 'sent_to_kitchen_at' => $now->copy()->subMinutes(7), 'ready_at' => null, 'prep_minutes' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 6. Table Reservations & Bar Tabs & Wastage & Shift
        DB::table('fb_table_reservations')->insert([
            ['tenant_id' => $tenantId, 'outlet_name' => 'The Grand Buffet', 'guest_name' => 'Dr. Nusrat Jahan', 'phone' => '+8801711223344', 'party_size' => 6, 'reserved_for' => $now->copy()->setTime(20, 0), 'table_no' => 'T-04', 'is_hotel_guest' => true, 'vip_tier' => 'vip', 'special_requests' => 'Birthday cake & candle setup', 'status' => 'confirmed', 'created_at' => $now, 'updated_at' => $now],
            ['tenant_id' => $tenantId, 'outlet_name' => 'Sky Lounge Bar', 'guest_name' => 'Mr. Tariqul Islam', 'phone' => '+8801811334455', 'party_size' => 4, 'reserved_for' => $now->copy()->setTime(21, 30), 'table_no' => 'B-03', 'is_hotel_guest' => false, 'vip_tier' => 'regular', 'special_requests' => 'Rooftop skyline table', 'status' => 'confirmed', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('fb_bar_tabs')->insert([
            'tenant_id' => $tenantId,
            'tab_code' => 'TAB-SKY-104',
            'guest_name' => 'Mr. David Chen',
            'room_number' => '301',
            'age_verified' => true,
            'card_hold_cents' => 1500000,
            'total_cents' => 420000,
            'status' => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('fb_wastage_logs')->insert([
            'tenant_id' => $tenantId,
            'outlet_name' => 'Main Kitchen',
            'item_name' => 'Atlantic Salmon Fillet',
            'quantity' => 1.5,
            'unit' => 'kg',
            'reason' => 'wrong_order',
            'cost_cents' => 480000,
            'recorded_by' => 'Sous Chef',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('fb_shift_reports')->insert([
            'tenant_id' => $tenantId,
            'outlet_name' => 'All F&B Outlets',
            'cashier_name' => 'Sadia Afrin (POS)',
            'report_type' => 'X',
            'opening_float_cents' => 2000000,
            'cash_cents' => 14200000,
            'card_cents' => 28500000,
            'mfs_cents' => 9600000,
            'room_charge_cents' => 11400000,
            'void_cents' => 165000,
            'discount_cents' => 210000,
            'variance_cents' => 0,
            'status' => 'open',
            'opened_at' => $now->copy()->setTime(8, 0),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

