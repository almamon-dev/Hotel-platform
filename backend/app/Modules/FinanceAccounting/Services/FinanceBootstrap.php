<?php

namespace App\Modules\FinanceAccounting\Services;

use Illuminate\Support\Facades\DB;

class FinanceBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('account_groups')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        DB::transaction(function () use ($tenantId): void {
            $now = now();
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            // 1. Account Groups
            $groupIds = [
                'AST' => DB::table('account_groups')->insertGetId([
                    'tenant_id' => $tenantId, 'code' => '1000', 'name' => 'Current & Fixed Assets', 'category' => 'asset', 'normal_balance' => 'debit', 'created_at' => $now, 'updated_at' => $now,
                ]),
                'LIA' => DB::table('account_groups')->insertGetId([
                    'tenant_id' => $tenantId, 'code' => '2000', 'name' => 'Current Liabilities & Taxes', 'category' => 'liability', 'normal_balance' => 'credit', 'created_at' => $now, 'updated_at' => $now,
                ]),
                'EQT' => DB::table('account_groups')->insertGetId([
                    'tenant_id' => $tenantId, 'code' => '3000', 'name' => 'Owner Equity & Retained Earnings', 'category' => 'equity', 'normal_balance' => 'credit', 'created_at' => $now, 'updated_at' => $now,
                ]),
                'REV' => DB::table('account_groups')->insertGetId([
                    'tenant_id' => $tenantId, 'code' => '4000', 'name' => 'Operating Revenue (USALI)', 'category' => 'revenue', 'normal_balance' => 'credit', 'created_at' => $now, 'updated_at' => $now,
                ]),
                'EXP' => DB::table('account_groups')->insertGetId([
                    'tenant_id' => $tenantId, 'code' => '5000', 'name' => 'Departmental & Undistributed Expenses', 'category' => 'expense', 'normal_balance' => 'debit', 'created_at' => $now, 'updated_at' => $now,
                ]),
            ];

            // 2. Chart of Accounts
            $coaRows = [
                ['group' => 'AST', 'code' => '1010', 'name' => 'Cash in Hand (Front Desk & POS)', 'type' => 'asset', 'bal' => 'debit', 'usali' => 'Cash'],
                ['group' => 'AST', 'code' => '1020', 'name' => 'BRAC Bank Operating Account', 'type' => 'asset', 'bal' => 'debit', 'usali' => 'Cash'],
                ['group' => 'AST', 'code' => '1030', 'name' => 'City Bank & MFS Settlement (bKash/Nagad)', 'type' => 'asset', 'bal' => 'debit', 'usali' => 'Cash'],
                ['group' => 'AST', 'code' => '1110', 'name' => 'Guest Ledger Receivable', 'type' => 'asset', 'bal' => 'debit', 'usali' => 'Accounts Receivable'],
                ['group' => 'AST', 'code' => '1120', 'name' => 'City Ledger (Corporate & OTA Receivable)', 'type' => 'asset', 'bal' => 'debit', 'usali' => 'Accounts Receivable'],
                ['group' => 'AST', 'code' => '1210', 'name' => 'Input VAT Receivable (Mushak 6.1)', 'type' => 'asset', 'bal' => 'debit', 'usali' => 'Prepaid & Tax'],
                ['group' => 'AST', 'code' => '1500', 'name' => 'Property, Plant & Equipment', 'type' => 'asset', 'bal' => 'debit', 'usali' => 'Fixed Assets'],
                ['group' => 'LIA', 'code' => '2010', 'name' => 'Accounts Payable — Trade Suppliers', 'type' => 'liability', 'bal' => 'credit', 'usali' => 'Accounts Payable'],
                ['group' => 'LIA', 'code' => '2110', 'name' => 'Output VAT Payable (15% Mushak 6.3)', 'type' => 'liability', 'bal' => 'credit', 'usali' => 'Tax Payable'],
                ['group' => 'LIA', 'code' => '2120', 'name' => 'Service Charge Payable (10%)', 'type' => 'liability', 'bal' => 'credit', 'usali' => 'Accrued Payroll'],
                ['group' => 'LIA', 'code' => '2130', 'name' => 'Withholding Tax Payable (VDS / AIT)', 'type' => 'liability', 'bal' => 'credit', 'usali' => 'Tax Payable'],
                ['group' => 'EQT', 'code' => '3010', 'name' => 'Paid-in Capital & Retained Earnings', 'type' => 'equity', 'bal' => 'credit', 'usali' => 'Equity'],
                ['group' => 'REV', 'code' => '4010', 'name' => 'Room Revenue — Transient & Corporate', 'type' => 'revenue', 'bal' => 'credit', 'usali' => 'Rooms'],
                ['group' => 'REV', 'code' => '4020', 'name' => 'Food & Beverage Revenue (POS)', 'type' => 'revenue', 'bal' => 'credit', 'usali' => 'Food & Beverage'],
                ['group' => 'REV', 'code' => '4030', 'name' => 'Spa, Wellness & Health Club Revenue', 'type' => 'revenue', 'bal' => 'credit', 'usali' => 'Other Operated Depts'],
                ['group' => 'REV', 'code' => '4040', 'name' => 'Banquet & Event Hall Revenue', 'type' => 'revenue', 'bal' => 'credit', 'usali' => 'Other Operated Depts'],
                ['group' => 'EXP', 'code' => '5010', 'name' => 'F&B Cost of Goods Sold (POS / Inventory)', 'type' => 'expense', 'bal' => 'debit', 'usali' => 'F&B Cost'],
                ['group' => 'EXP', 'code' => '5020', 'name' => 'Rooms & Housekeeping Payroll & Supplies', 'type' => 'expense', 'bal' => 'debit', 'usali' => 'Rooms Expense'],
                ['group' => 'EXP', 'code' => '5030', 'name' => 'Utilities, Power & Engineering Maintenance', 'type' => 'expense', 'bal' => 'debit', 'usali' => 'Property Operations'],
                ['group' => 'EXP', 'code' => '5040', 'name' => 'Depreciation Expense', 'type' => 'expense', 'bal' => 'debit', 'usali' => 'Fixed Charges'],
            ];

            $coaIds = [];
            foreach ($coaRows as $row) {
                $coaIds[$row['code']] = DB::table('chart_of_accounts')->insertGetId([
                    'tenant_id' => $tenantId,
                    'group_id' => $groupIds[$row['group']],
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'account_type' => $row['type'],
                    'normal_balance' => $row['bal'],
                    'usali_category' => $row['usali'],
                    'is_postable' => true,
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3. Cost & Revenue Centers
            $ccIds = [
                'CC-100' => DB::table('cost_centers')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CC-100', 'name' => 'Rooms Division', 'department_name' => 'Front Desk', 'center_type' => 'revenue_center', 'created_at' => $now, 'updated_at' => $now]),
                'CC-200' => DB::table('cost_centers')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CC-200', 'name' => 'Food & Beverage', 'department_name' => 'F&B / POS', 'center_type' => 'revenue_center', 'created_at' => $now, 'updated_at' => $now]),
                'CC-300' => DB::table('cost_centers')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CC-300', 'name' => 'Spa & Banquet', 'department_name' => 'Spa & Events', 'center_type' => 'revenue_center', 'created_at' => $now, 'updated_at' => $now]),
                'CC-400' => DB::table('cost_centers')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CC-400', 'name' => 'Engineering & Admin', 'department_name' => 'Finance & Admin', 'center_type' => 'cost_center', 'created_at' => $now, 'updated_at' => $now]),
            ];

            // 4. Fiscal Period & Yesterday Lock
            $periodId = DB::table('fiscal_periods')->insertGetId([
                'tenant_id' => $tenantId,
                'code' => date('Y-m'),
                'name' => date('F Y'),
                'start_date' => date('Y-m-01'),
                'end_date' => date('Y-m-t'),
                'status' => 'open',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('period_locks')->insert([
                'tenant_id' => $tenantId,
                'business_date' => $yesterday,
                'is_locked' => true,
                'locked_by' => 'Night Auditor (Auto)',
                'locked_at' => now()->subHours(10),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // 5. Balanced Opening & Today Double-Entry Journals (in paisa/cents: 100 = 1 BDT)
            $seedJournals = [
                [
                    'no' => 'JE-202612-0001',
                    'date' => $yesterday,
                    'module' => 'manual',
                    'ref' => 'OPEN-BAL',
                    'desc' => 'Opening Cash, Bank, Fixed Assets & Equity Balance',
                    'lines' => [
                        ['acct' => '1010', 'cc' => null, 'dr' => 45000000, 'cr' => 0, 'memo' => 'Cash float'],
                        ['acct' => '1020', 'cc' => null, 'dr' => 485000000, 'cr' => 0, 'memo' => 'BRAC Bank'],
                        ['acct' => '1030', 'cc' => null, 'dr' => 112000000, 'cr' => 0, 'memo' => 'MFS & Card settlement'],
                        ['acct' => '1500', 'cc' => 'CC-400', 'dr' => 1250000000, 'cr' => 0, 'memo' => 'Hotel Building & FF&E'],
                        ['acct' => '3010', 'cc' => null, 'dr' => 0, 'cr' => 1892000000, 'memo' => 'Owner Equity'],
                    ],
                ],
                [
                    'no' => 'JE-202612-0002',
                    'date' => $today,
                    'module' => 'front_desk',
                    'ref' => 'FD-FOLIO-108',
                    'desc' => 'Auto-post Room Revenue + 10% SC + 15% VAT',
                    'lines' => [
                        ['acct' => '1110', 'cc' => 'CC-100', 'dr' => 52500000, 'cr' => 0, 'memo' => 'In-house guest folios'],
                        ['acct' => '4010', 'cc' => 'CC-100', 'dr' => 0, 'cr' => 42000000, 'memo' => 'Room revenue'],
                        ['acct' => '2120', 'cc' => 'CC-100', 'dr' => 0, 'cr' => 4200000, 'memo' => '10% Service charge'],
                        ['acct' => '2110', 'cc' => 'CC-100', 'dr' => 0, 'cr' => 6300000, 'memo' => '15% Output VAT'],
                    ],
                ],
                [
                    'no' => 'JE-202612-0003',
                    'date' => $today,
                    'module' => 'pos',
                    'ref' => 'POS-Z-041',
                    'desc' => 'Auto-post F&B POS Dining & Banquet Sales',
                    'lines' => [
                        ['acct' => '1030', 'cc' => 'CC-200', 'dr' => 26250000, 'cr' => 0, 'memo' => 'Card & bKash POS settlements'],
                        ['acct' => '4020', 'cc' => 'CC-200', 'dr' => 0, 'cr' => 21000000, 'memo' => 'F&B POS sales'],
                        ['acct' => '2120', 'cc' => 'CC-200', 'dr' => 0, 'cr' => 2100000, 'memo' => '10% Service charge'],
                        ['acct' => '2110', 'cc' => 'CC-200', 'dr' => 0, 'cr' => 3150000, 'memo' => '15% Output VAT'],
                    ],
                ],
                [
                    'no' => 'JE-202612-0004',
                    'date' => $today,
                    'module' => 'ap',
                    'ref' => 'AP-2026-019',
                    'desc' => 'F&B Inventory & Utility Supplier Bills + Input VAT',
                    'lines' => [
                        ['acct' => '5010', 'cc' => 'CC-200', 'dr' => 11500000, 'cr' => 0, 'memo' => 'Kitchen ingredients COGS'],
                        ['acct' => '5030', 'cc' => 'CC-400', 'dr' => 6500000, 'cr' => 0, 'memo' => 'DESCO Power & Gas'],
                        ['acct' => '1210', 'cc' => null, 'dr' => 2700000, 'cr' => 0, 'memo' => 'Input VAT Mushak 6.1'],
                        ['acct' => '2010', 'cc' => null, 'dr' => 0, 'cr' => 19800000, 'memo' => 'Suppliers payable'],
                        ['acct' => '2130', 'cc' => null, 'dr' => 0, 'cr' => 900000, 'memo' => 'VDS/AIT withheld'],
                    ],
                ],
            ];

            foreach ($seedJournals as $j) {
                $totalDr = array_sum(array_column($j['lines'], 'dr'));
                $totalCr = array_sum(array_column($j['lines'], 'cr'));

                $jeId = DB::table('journal_entries')->insertGetId([
                    'tenant_id' => $tenantId,
                    'entry_no' => $j['no'],
                    'entry_date' => $j['date'],
                    'business_date' => $j['date'],
                    'fiscal_period_id' => $periodId,
                    'source_module' => $j['module'],
                    'source_ref' => $j['ref'],
                    'description' => $j['desc'],
                    'status' => 'posted',
                    'total_debit_cents' => $totalDr,
                    'total_credit_cents' => $totalCr,
                    'currency' => 'BDT',
                    'exchange_rate' => 1.000000,
                    'created_by_name' => 'Finance Engine',
                    'approved_by_name' => 'Financial Controller',
                    'posted_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($j['lines'] as $l) {
                    DB::table('journal_lines')->insert([
                        'tenant_id' => $tenantId,
                        'journal_entry_id' => $jeId,
                        'account_id' => $coaIds[$l['acct']],
                        'cost_center_id' => $l['cc'] ? $ccIds[$l['cc']] : null,
                        'debit_cents' => $l['dr'],
                        'credit_cents' => $l['cr'],
                        'base_debit_cents' => $l['dr'],
                        'base_credit_cents' => $l['cr'],
                        'memo' => $l['memo'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // 6. Night Audit (Yesterday Completed, Today Ready/Running)
            $todayAuditId = DB::table('night_audits')->insertGetId([
                'tenant_id' => $tenantId,
                'business_date' => $today,
                'status' => 'running',
                'started_by' => 'Night Auditor',
                'started_at' => $now,
                'room_revenue_cents' => 42000000,
                'fb_revenue_cents' => 21000000,
                'other_revenue_cents' => 8500000,
                'total_tax_cents' => 10725000,
                'total_payments_cents' => 69500000,
                'variance_cents' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $steps = [
                ['order' => 1, 'key' => 'pre_audit_check', 'title' => 'Pre-Audit Validation (Open POS, Shifts, Pending Check-ins/outs)', 'status' => 'passed', 'details' => '2 minor warnings flagged in exceptions; zero hard blockers.'],
                ['order' => 2, 'key' => 'post_room_tax', 'title' => 'Auto-Post Room Rent, Service Charge & VAT (Occupied Rooms)', 'status' => 'completed', 'details' => 'Posted 42 occupied rooms totaling ৳420,000 + taxes.'],
                ['order' => 3, 'key' => 'no_show', 'title' => 'Process No-Show Reservations & Policy Charges', 'status' => 'pending', 'details' => '1 unconfirmed late arrival pending no-show charge.'],
                ['order' => 4, 'key' => 'reconcile_pos', 'title' => 'Reconcile Departmental Revenue vs POS Z-Reports', 'status' => 'pending', 'details' => 'Awaiting final outlet Z-report verification.'],
                ['order' => 5, 'key' => 'reconcile_cash', 'title' => 'Reconcile Cashier Shifts, Cash, Card, bKash/Nagad & City Ledger', 'status' => 'pending', 'details' => 'Verify drawer counts against system totals.'],
                ['order' => 6, 'key' => 'rollover_lock', 'title' => 'Generate Flash/Trial Balance, Advance Business Date & Lock Day', 'status' => 'pending', 'details' => 'Locks all transactions for '.$today.'.'],
            ];

            foreach ($steps as $s) {
                DB::table('night_audit_steps')->insert([
                    'tenant_id' => $tenantId,
                    'night_audit_id' => $todayAuditId,
                    'step_order' => $s['order'],
                    'step_key' => $s['key'],
                    'title' => $s['title'],
                    'status' => $s['status'],
                    'details' => $s['details'],
                    'completed_at' => $s['status'] === 'completed' || $s['status'] === 'passed' ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('night_audit_exceptions')->insert([
                ['tenant_id' => $tenantId, 'night_audit_id' => $todayAuditId, 'module' => 'fb_pos', 'severity' => 'warning', 'title' => 'Open POS Table Bill — Skyline Lounge T-04', 'reference_code' => 'POS-1042', 'amount_cents' => 485000, 'status' => 'open', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'night_audit_id' => $todayAuditId, 'module' => 'front_desk', 'severity' => 'warning', 'title' => 'Pending No-Show Check — Reservation #RES-884', 'reference_code' => 'RES-884', 'amount_cents' => 1250000, 'status' => 'open', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 7. Daily Revenue Snapshots
            $snapshots = [
                ['date' => $today, 'dept' => 'Room', 'outlet' => 'Front Desk PMS', 'rate' => 'BAR / Corporate', 'pay' => 'city_ledger', 'net' => 26000000, 'sc' => 2600000, 'vat' => 3900000],
                ['date' => $today, 'dept' => 'Room', 'outlet' => 'Front Desk PMS', 'rate' => 'OTA Prepaid', 'pay' => 'card', 'net' => 16000000, 'sc' => 1600000, 'vat' => 2400000],
                ['date' => $today, 'dept' => 'F&B', 'outlet' => 'Aurelia All-Day Dining', 'rate' => 'Standard', 'pay' => 'mfs', 'net' => 13500000, 'sc' => 1350000, 'vat' => 2025000],
                ['date' => $today, 'dept' => 'F&B', 'outlet' => 'Skyline Rooftop Lounge', 'rate' => 'Standard', 'pay' => 'cash', 'net' => 7500000, 'sc' => 750000, 'vat' => 1125000],
                ['date' => $today, 'dept' => 'Spa', 'outlet' => 'Serenity Spa & Pool', 'rate' => 'Package', 'pay' => 'card', 'net' => 3500000, 'sc' => 350000, 'vat' => 525000],
                ['date' => $today, 'dept' => 'Event', 'outlet' => 'Grand Ballroom', 'rate' => 'Banquet', 'pay' => 'transfer', 'net' => 5000000, 'sc' => 500000, 'vat' => 750000],
                ['date' => $yesterday, 'dept' => 'Room', 'outlet' => 'Front Desk PMS', 'rate' => 'BAR', 'pay' => 'card', 'net' => 39500000, 'sc' => 3950000, 'vat' => 5925000],
                ['date' => $yesterday, 'dept' => 'F&B', 'outlet' => 'Aurelia All-Day Dining', 'rate' => 'Standard', 'pay' => 'mfs', 'net' => 19000000, 'sc' => 1900000, 'vat' => 2850000],
            ];
            foreach ($snapshots as $sn) {
                DB::table('daily_revenue_snapshots')->insert([
                    'tenant_id' => $tenantId,
                    'business_date' => $sn['date'],
                    'department' => $sn['dept'],
                    'outlet_name' => $sn['outlet'],
                    'rate_type' => $sn['rate'],
                    'payment_method' => $sn['pay'],
                    'net_amount_cents' => $sn['net'],
                    'service_charge_cents' => $sn['sc'],
                    'vat_cents' => $sn['vat'],
                    'gross_amount_cents' => $sn['net'] + $sn['sc'] + $sn['vat'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 8. AR (City Ledger & Aging Invoices)
            $cl1 = DB::table('city_ledger_accounts')->insertGetId(['tenant_id' => $tenantId, 'account_code' => 'CL-101', 'company_name' => 'Grameenphone Corporate', 'category' => 'corporate', 'credit_limit_cents' => 150000000, 'current_balance_cents' => 84500000, 'payment_terms_days' => 30, 'created_at' => $now, 'updated_at' => $now]);
            $cl2 = DB::table('city_ledger_accounts')->insertGetId(['tenant_id' => $tenantId, 'account_code' => 'CL-102', 'company_name' => 'Booking.com OTA Settlement', 'category' => 'ota', 'credit_limit_cents' => 100000000, 'current_balance_cents' => 112000000, 'payment_terms_days' => 15, 'created_at' => $now, 'updated_at' => $now]);

            DB::table('ar_invoices')->insert([
                ['tenant_id' => $tenantId, 'invoice_no' => 'INV-2026-091', 'ledger_type' => 'city', 'city_ledger_account_id' => $cl1, 'customer_name' => 'Grameenphone Corporate', 'folio_ref' => 'FOL-882', 'issue_date' => date('Y-m-d', strtotime('-12 days')), 'due_date' => date('Y-m-d', strtotime('+18 days')), 'subtotal_cents' => 45000000, 'vat_cents' => 6750000, 'total_cents' => 51750000, 'paid_cents' => 0, 'status' => 'open', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'invoice_no' => 'INV-2026-074', 'ledger_type' => 'city', 'city_ledger_account_id' => $cl2, 'customer_name' => 'Booking.com OTA Settlement', 'folio_ref' => 'OTA-441', 'issue_date' => date('Y-m-d', strtotime('-45 days')), 'due_date' => date('Y-m-d', strtotime('-30 days')), 'subtotal_cents' => 60000000, 'vat_cents' => 9000000, 'total_cents' => 69000000, 'paid_cents' => 0, 'status' => 'overdue', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'invoice_no' => 'INV-2026-052', 'ledger_type' => 'city', 'city_ledger_account_id' => $cl1, 'customer_name' => 'Grameenphone Corporate', 'folio_ref' => 'FOL-710', 'issue_date' => date('Y-m-d', strtotime('-72 days')), 'due_date' => date('Y-m-d', strtotime('-42 days')), 'subtotal_cents' => 28000000, 'vat_cents' => 4200000, 'total_cents' => 32200000, 'paid_cents' => 0, 'status' => 'overdue', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'invoice_no' => 'INV-2026-018', 'ledger_type' => 'guest', 'city_ledger_account_id' => null, 'customer_name' => 'Rahim Chowdhury (Suite 901)', 'folio_ref' => 'FOL-901', 'issue_date' => date('Y-m-d', strtotime('-95 days')), 'due_date' => date('Y-m-d', strtotime('-80 days')), 'subtotal_cents' => 15000000, 'vat_cents' => 2250000, 'total_cents' => 17250000, 'paid_cents' => 0, 'status' => 'overdue', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 9. AP (Suppliers & 3-Way Match Bills)
            $sup1 = DB::table('suppliers')->insertGetId(['tenant_id' => $tenantId, 'code' => 'SUP-01', 'name' => 'Bengal Fresh Foods Ltd', 'bin_no' => '001248591-0101', 'tin_no' => '481920381294', 'payment_terms_days' => 15, 'created_at' => $now, 'updated_at' => $now]);
            $sup2 = DB::table('suppliers')->insertGetId(['tenant_id' => $tenantId, 'code' => 'SUP-02', 'name' => 'Apex Linen & Amenities', 'bin_no' => '004918273-0202', 'tin_no' => '729103847123', 'payment_terms_days' => 30, 'created_at' => $now, 'updated_at' => $now]);

            DB::table('ap_bills')->insert([
                ['tenant_id' => $tenantId, 'bill_no' => 'AP-2026-019', 'supplier_id' => $sup1, 'po_no' => 'PO-4012', 'grn_no' => 'GRN-3089', 'three_way_matched' => true, 'bill_date' => $yesterday, 'due_date' => date('Y-m-d', strtotime('+5 days')), 'subtotal_cents' => 11500000, 'vat_cents' => 1725000, 'ait_vds_cents' => 575000, 'total_cents' => 12650000, 'paid_cents' => 0, 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'bill_no' => 'AP-2026-020', 'supplier_id' => $sup2, 'po_no' => 'PO-4018', 'grn_no' => null, 'three_way_matched' => false, 'bill_date' => $today, 'due_date' => date('Y-m-d', strtotime('+22 days')), 'subtotal_cents' => 18000000, 'vat_cents' => 2700000, 'ait_vds_cents' => 900000, 'total_cents' => 19800000, 'paid_cents' => 0, 'status' => 'pending_approval', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'bill_no' => 'AP-2026-011', 'supplier_id' => $sup1, 'po_no' => 'PO-3980', 'grn_no' => 'GRN-3011', 'three_way_matched' => true, 'bill_date' => date('Y-m-d', strtotime('-20 days')), 'due_date' => date('Y-m-d', strtotime('-5 days')), 'subtotal_cents' => 8500000, 'vat_cents' => 1275000, 'ait_vds_cents' => 425000, 'total_cents' => 9350000, 'paid_cents' => 0, 'status' => 'overdue', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 10. Bank Accounts & Reconciliation Transactions
            $bank1 = DB::table('bank_accounts')->insertGetId(['tenant_id' => $tenantId, 'account_name' => 'BRAC Bank Main Operating', 'bank_name' => 'BRAC Bank PLC', 'account_no' => '1501-2048-9910', 'currency' => 'BDT', 'book_balance_cents' => 485000000, 'bank_balance_cents' => 489200000, 'unreconciled_count' => 2, 'created_at' => $now, 'updated_at' => $now]);
            $bank2 = DB::table('bank_accounts')->insertGetId(['tenant_id' => $tenantId, 'account_name' => 'bKash / Nagad & Card Merchant', 'bank_name' => 'The City Bank PLC', 'account_no' => '2104-8812-3301', 'currency' => 'BDT', 'book_balance_cents' => 112000000, 'bank_balance_cents' => 112000000, 'unreconciled_count' => 1, 'created_at' => $now, 'updated_at' => $now]);

            DB::table('bank_transactions')->insert([
                ['tenant_id' => $tenantId, 'bank_account_id' => $bank1, 'txn_date' => $today, 'reference' => 'BEFTN-99412', 'description' => 'Grand Ballroom Banquet Advance — Summit Group', 'direction' => 'credit', 'amount_cents' => 5750000, 'channel' => 'bank_transfer', 'reconciled' => false, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'bank_account_id' => $bank1, 'txn_date' => $yesterday, 'reference' => 'CHQ-441209', 'description' => 'Bengal Fresh Foods Settlement', 'direction' => 'debit', 'amount_cents' => 1550000, 'channel' => 'cheque', 'reconciled' => false, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'bank_account_id' => $bank2, 'txn_date' => $today, 'reference' => 'BKASH-SET-07', 'description' => 'bKash Merchant Batch Settlement', 'direction' => 'credit', 'amount_cents' => 14850000, 'channel' => 'bkash', 'reconciled' => false, 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 11. Bangladesh VAT & Mushak
            DB::table('tax_codes')->insert([
                ['tenant_id' => $tenantId, 'code' => 'VAT-15', 'name' => 'Standard Output/Input VAT (15%)', 'rate_bps' => 1500, 'tax_type' => 'vat', 'effective_from' => '2026-01-01', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'SC-10', 'name' => 'Hotel & Restaurant Service Charge (10%)', 'rate_bps' => 1000, 'tax_type' => 'service_charge', 'effective_from' => '2026-01-01', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'VDS-5', 'name' => 'VAT Deducted at Source (VDS 5%)', 'rate_bps' => 500, 'tax_type' => 'vds', 'effective_from' => '2026-01-01', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'AIT-10', 'name' => 'Advance Income Tax / TDS (10%)', 'rate_bps' => 1000, 'tax_type' => 'tds', 'effective_from' => '2026-01-01', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('mushak_forms')->insert([
                ['tenant_id' => $tenantId, 'form_code' => '6.3', 'title' => 'Tax Invoice Register (Room & F&B Sales)', 'period_code' => date('Y-m'), 'reference_no' => 'M63-202612-01', 'taxable_amount_cents' => 63000000, 'vat_amount_cents' => 9450000, 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'form_code' => '6.1', 'title' => 'Purchase Register (Input VAT Credit)', 'period_code' => date('Y-m'), 'reference_no' => 'M61-202612-01', 'taxable_amount_cents' => 18000000, 'vat_amount_cents' => 2700000, 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'form_code' => '9.1', 'title' => 'Monthly VAT Return Summary (Net Payable)', 'period_code' => date('Y-m'), 'reference_no' => 'M91-202612-01', 'taxable_amount_cents' => 45000000, 'vat_amount_cents' => 6750000, 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 12. Budgets & Fixed Assets
            DB::table('finance_budgets')->insert([
                ['tenant_id' => $tenantId, 'fiscal_year' => '2026-2027', 'department' => 'Food & Beverage', 'account_code' => '5010', 'account_name' => 'F&B COGS & Kitchen', 'budget_type' => 'opex', 'allocated_cents' => 100000000, 'actual_cents' => 112000000, 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'fiscal_year' => '2026-2027', 'department' => 'Rooms Division', 'account_code' => '5020', 'account_name' => 'Housekeeping & Rooms Supplies', 'budget_type' => 'opex', 'allocated_cents' => 85000000, 'actual_cents' => 71000000, 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'fiscal_year' => '2026-2027', 'department' => 'Engineering', 'account_code' => '5030', 'account_name' => 'Utilities & Power', 'budget_type' => 'opex', 'allocated_cents' => 60000000, 'actual_cents' => 64500000, 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'fiscal_year' => '2026-2027', 'department' => 'Property Capex', 'account_code' => '1500', 'account_name' => 'HVAC & Kitchen Equipment Upgrade', 'budget_type' => 'capex', 'allocated_cents' => 250000000, 'actual_cents' => 145000000, 'status' => 'approved', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('fixed_assets')->insert([
                ['tenant_id' => $tenantId, 'asset_code' => 'FA-1001', 'name' => 'Central Chiller & HVAC Plant', 'department' => 'Engineering', 'acquisition_date' => '2025-01-15', 'cost_cents' => 450000000, 'accumulated_dep_cents' => 90000000, 'useful_life_months' => 120, 'method' => 'straight_line', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'asset_code' => 'FA-1002', 'name' => 'Commercial Rational Combi Ovens (x4)', 'department' => 'Food & Beverage', 'acquisition_date' => '2025-06-01', 'cost_cents' => 120000000, 'accumulated_dep_cents' => 30000000, 'useful_life_months' => 60, 'method' => 'straight_line', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 13. Pending Approvals
            DB::table('finance_approvals')->insert([
                ['tenant_id' => $tenantId, 'request_type' => 'refund', 'reference_no' => 'REF-2026-14', 'title' => 'Suite 802 Early Checkout Refund', 'amount_cents' => 2450000, 'tier' => 'controller', 'requested_by_id' => 99901, 'requested_by_name' => 'Front Desk Supervisor', 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'request_type' => 'ap_bill', 'reference_no' => 'AP-2026-020', 'title' => 'Apex Linen & Amenities Bill (GRN Pending)', 'amount_cents' => 19800000, 'tier' => 'cfo', 'requested_by_id' => 99902, 'requested_by_name' => 'Accounts Executive', 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'request_type' => 'journal', 'reference_no' => 'MJE-2026-09', 'title' => 'Accrued Monthly Electricity Provision', 'amount_cents' => 6500000, 'tier' => 'manager', 'requested_by_id' => 99903, 'requested_by_name' => 'Senior Accountant', 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 14. Immutable Audit Log
            DB::table('finance_audit_logs')->insert([
                ['tenant_id' => $tenantId, 'actor_name' => 'Night Auditor (Auto)', 'actor_role' => 'night_auditor', 'action' => 'period.locked', 'entity_type' => 'period_lock', 'entity_ref' => $yesterday, 'summary' => "Locked business date {$yesterday} after Night Audit completion.", 'ip_address' => '127.0.0.1', 'created_at' => now()->subHours(10)],
                ['tenant_id' => $tenantId, 'actor_name' => 'Finance Engine', 'actor_role' => 'system', 'action' => 'journal.posted', 'entity_type' => 'journal_entry', 'entity_ref' => 'JE-202612-0002', 'summary' => 'Auto-posted Front Desk Room Revenue & 15% Output VAT.', 'ip_address' => '127.0.0.1', 'created_at' => $now],
            ]);
        });
    }
}

