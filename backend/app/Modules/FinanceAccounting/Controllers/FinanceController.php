<?php

namespace App\Modules\FinanceAccounting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FinanceAccounting\Services\DoubleEntryService;
use App\Modules\FinanceAccounting\Services\FinanceBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FinanceController extends Controller
{
    public function __construct(
        private readonly DoubleEntryService $doubleEntry,
    ) {}

    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        FinanceBootstrap::ensureInitialized($tenantId);

        return [$user, $tenantId];
    }

    /**
     * GET /api/v1/finance/overview — All 10 Executive Finance Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // 1. Today's Revenue by Department
        $todaySnapshots = DB::table('daily_revenue_snapshots')
            ->where('tenant_id', $tenantId)
            ->where('business_date', $today)
            ->get();

        $byDepartment = [
            'Room' => (int) $todaySnapshots->where('department', 'Room')->sum('net_amount_cents'),
            'F&B' => (int) $todaySnapshots->where('department', 'F&B')->sum('net_amount_cents'),
            'Spa' => (int) $todaySnapshots->where('department', 'Spa')->sum('net_amount_cents'),
            'Event' => (int) $todaySnapshots->where('department', 'Event')->sum('net_amount_cents'),
            'Other' => (int) $todaySnapshots->whereNotIn('department', ['Room', 'F&B', 'Spa', 'Event'])->sum('net_amount_cents'),
        ];
        $todayRevenueTotal = array_sum($byDepartment);
        $todayGrossTotal = (int) $todaySnapshots->sum('gross_amount_cents');

        // 2. Night Audit Status
        $audit = DB::table('night_audits')
            ->where('tenant_id', $tenantId)
            ->where('business_date', $today)
            ->first();
        $auditSteps = $audit
            ? DB::table('night_audit_steps')->where('night_audit_id', $audit->id)->orderBy('step_order')->get()
            : collect();
        $remainingSteps = $auditSteps->where('status', 'pending')->count();
        $lastLocked = DB::table('period_locks')
            ->where('tenant_id', $tenantId)
            ->where('is_locked', true)
            ->orderByDesc('business_date')
            ->first();

        // 3. Payment Summary
        $payments = [
            'cash' => (int) $todaySnapshots->where('payment_method', 'cash')->sum('gross_amount_cents'),
            'card' => (int) $todaySnapshots->where('payment_method', 'card')->sum('gross_amount_cents'),
            'mfs' => (int) $todaySnapshots->where('payment_method', 'mfs')->sum('gross_amount_cents'),
            'transfer' => (int) $todaySnapshots->where('payment_method', 'transfer')->sum('gross_amount_cents'),
            'city_ledger' => (int) $todaySnapshots->where('payment_method', 'city_ledger')->sum('gross_amount_cents'),
        ];

        // 4. Receivables & Aging (0-30, 31-60, 61-90, 90+)
        $arInvoices = DB::table('ar_invoices')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['open', 'partial', 'overdue'])
            ->get();

        $aging = ['0_30' => 0, '31_60' => 0, '61_90' => 0, '90_plus' => 0];
        $totalAr = 0;
        foreach ($arInvoices as $inv) {
            $due = max(0, (int) $inv->total_cents - (int) $inv->paid_cents);
            $totalAr += $due;
            $days = (int) floor((strtotime($today) - strtotime($inv->issue_date)) / 86400);
            if ($days <= 30) {
                $aging['0_30'] += $due;
            } elseif ($days <= 60) {
                $aging['31_60'] += $due;
            } elseif ($days <= 90) {
                $aging['61_90'] += $due;
            } else {
                $aging['90_plus'] += $due;
            }
        }

        // 5. Payables (7 days, 30 days, overdue)
        $apBills = DB::table('ap_bills')
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending_approval', 'approved', 'scheduled', 'overdue'])
            ->get();

        $payables = ['due_7d_cents' => 0, 'due_30d_cents' => 0, 'overdue_cents' => 0, 'total_cents' => 0];
        foreach ($apBills as $bill) {
            $rem = max(0, (int) $bill->total_cents - (int) $bill->paid_cents);
            $payables['total_cents'] += $rem;
            $daysUntilDue = (int) floor((strtotime($bill->due_date) - strtotime($today)) / 86400);
            if ($daysUntilDue < 0 || $bill->status === 'overdue') {
                $payables['overdue_cents'] += $rem;
            } elseif ($daysUntilDue <= 7) {
                $payables['due_7d_cents'] += $rem;
            } elseif ($daysUntilDue <= 30) {
                $payables['due_30d_cents'] += $rem;
            }
        }

        // 6. Cash & Bank
        $cashAccount = DB::table('chart_of_accounts')->where('tenant_id', $tenantId)->where('code', '1010')->first();
        $cashInHand = $cashAccount
            ? (int) DB::table('journal_lines')->where('tenant_id', $tenantId)->where('account_id', $cashAccount->id)->selectRaw('COALESCE(SUM(debit_cents) - SUM(credit_cents), 0) as bal')->value('bal')
            : 0;
        $bankAccounts = DB::table('bank_accounts')->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $bankBalance = (int) $bankAccounts->sum('book_balance_cents');
        $unreconciledCount = (int) DB::table('bank_transactions')->where('tenant_id', $tenantId)->where('reconciled', false)->count();

        // 7. VAT Summary (This Month Output, Input, Net)
        $mushak63 = DB::table('mushak_forms')->where('tenant_id', $tenantId)->where('form_code', '6.3')->sum('vat_amount_cents');
        $mushak61 = DB::table('mushak_forms')->where('tenant_id', $tenantId)->where('form_code', '6.1')->sum('vat_amount_cents');
        $outputVat = (int) $mushak63;
        $inputVat = (int) $mushak61;
        $netVat = max(0, $outputVat - $inputVat);

        // 8. Budget vs Actual
        $budgets = DB::table('finance_budgets')->where('tenant_id', $tenantId)->get();
        $budgetAllocated = (int) $budgets->sum('allocated_cents');
        $budgetActual = (int) $budgets->sum('actual_cents');
        $overspentItems = $budgets->filter(fn ($b) => $b->actual_cents > $b->allocated_cents)->values();

        // 9. Pending Approvals
        $pendingApprovals = DB::table('finance_approvals')
            ->where('tenant_id', $tenantId)
            ->where('status', 'pending')
            ->orderByDesc('amount_cents')
            ->get();

        // 10. Alerts
        $alerts = [];
        $openExceptions = DB::table('night_audit_exceptions')->where('tenant_id', $tenantId)->where('status', 'open')->count();
        if ($openExceptions > 0) {
            $alerts[] = ['severity' => 'warning', 'code' => 'NIGHT_AUDIT_EXC', 'message' => "{$openExceptions} open Night Audit exception(s) need review before day lock."];
        }
        $overCredit = DB::table('city_ledger_accounts')->where('tenant_id', $tenantId)->whereColumn('current_balance_cents', '>', 'credit_limit_cents')->get();
        foreach ($overCredit as $cl) {
            $alerts[] = ['severity' => 'critical', 'code' => 'CREDIT_LIMIT', 'message' => "{$cl->company_name} exceeded credit limit."];
        }
        foreach ($overspentItems as $ov) {
            $alerts[] = ['severity' => 'warning', 'code' => 'BUDGET_OVER', 'message' => "{$ov->department} ({$ov->account_name}) exceeded allocated budget."];
        }
        if ($payables['overdue_cents'] > 0) {
            $alerts[] = ['severity' => 'critical', 'code' => 'AP_OVERDUE', 'message' => 'Overdue supplier bills pending payment run.'];
        }

        return response()->json([
            'business_date' => $today,
            'last_locked_date' => $lastLocked?->business_date ?? $yesterday,
            'today_revenue' => [
                'net_cents' => $todayRevenueTotal,
                'gross_cents' => $todayGrossTotal,
                'by_department' => $byDepartment,
            ],
            'night_audit' => [
                'started' => $audit !== null,
                'status' => $audit?->status ?? 'pending',
                'remaining_steps' => $remainingSteps,
                'total_steps' => $auditSteps->count(),
                'last_audit_date' => $lastLocked?->business_date ?? $yesterday,
            ],
            'payments' => $payments,
            'receivables' => [
                'total_cents' => $totalAr,
                'aging' => $aging,
            ],
            'payables' => $payables,
            'cash_bank' => [
                'cash_in_hand_cents' => $cashInHand,
                'bank_balance_cents' => $bankBalance,
                'unreconciled_count' => $unreconciledCount,
            ],
            'vat_summary' => [
                'output_vat_cents' => $outputVat,
                'input_vat_cents' => $inputVat,
                'net_payable_cents' => $netVat,
            ],
            'budget' => [
                'allocated_cents' => $budgetAllocated,
                'actual_cents' => $budgetActual,
                'overspent_count' => $overspentItems->count(),
                'overspent' => $overspentItems,
            ],
            'pending_approvals' => [
                'count' => $pendingApprovals->count(),
                'items' => $pendingApprovals,
            ],
            'alerts' => $alerts,
        ]);
    }

    /**
     * GET /api/v1/finance/night-audit
     */
    public function nightAudit(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $today = date('Y-m-d');

        $audit = DB::table('night_audits')->where('tenant_id', $tenantId)->where('business_date', $today)->first();
        $steps = $audit ? DB::table('night_audit_steps')->where('night_audit_id', $audit->id)->orderBy('step_order')->get() : collect();
        $exceptions = $audit ? DB::table('night_audit_exceptions')->where('night_audit_id', $audit->id)->orderByDesc('id')->get() : collect();
        $locks = DB::table('period_locks')->where('tenant_id', $tenantId)->orderByDesc('business_date')->limit(10)->get();

        return response()->json([
            'audit' => $audit,
            'steps' => $steps,
            'exceptions' => $exceptions,
            'period_locks' => $locks,
        ]);
    }

    /**
     * POST /api/v1/finance/night-audit/steps/{id}/run
     */
    public function runNightAuditStep(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $step = DB::table('night_audit_steps')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $step) {
            return response()->json(['message' => 'Night audit step not found.'], 404);
        }

        $audit = DB::table('night_audits')->where('id', $step->night_audit_id)->first();
        if ($step->step_key === 'rollover_lock') {
            $openBlockers = DB::table('night_audit_exceptions')
                ->where('night_audit_id', $audit->id)
                ->where('severity', 'blocker')
                ->where('status', 'open')
                ->count();

            if ($openBlockers > 0) {
                return response()->json(['message' => 'Cannot lock business date while blocker exceptions remain open.'], 422);
            }
        }

        DB::transaction(function () use ($tenantId, $step, $audit, $user): void {
            $now = now();
            DB::table('night_audit_steps')->where('id', $step->id)->update([
                'status' => 'completed',
                'completed_at' => $now,
                'updated_at' => $now,
            ]);

            if ($step->step_key === 'rollover_lock') {
                DB::table('night_audits')->where('id', $audit->id)->update([
                    'status' => 'completed',
                    'completed_by' => $user->name,
                    'completed_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('period_locks')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'business_date' => $audit->business_date],
                    ['is_locked' => true, 'locked_by' => $user->name, 'locked_at' => $now, 'updated_at' => $now, 'created_at' => $now],
                );
            }

            $this->doubleEntry->logAudit($tenantId, $user, 'night_audit.step_completed', 'night_audit', $audit->business_date, "Completed step: {$step->title}");
        });

        return $this->nightAudit($request);
    }

    /**
     * PATCH /api/v1/finance/night-audit/exceptions/{id}/resolve
     */
    public function resolveException(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        DB::table('night_audit_exceptions')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->update([
                'status' => 'resolved',
                'resolved_by' => $user->name,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

        $this->doubleEntry->logAudit($tenantId, $user, 'night_audit.exception_resolved', 'night_audit_exception', (string) $id, "Resolved night audit exception #{$id}");

        return $this->nightAudit($request);
    }

    /**
     * POST /api/v1/finance/night-audit/rollback
     */
    public function rollbackNightAudit(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $reason = trim((string) $request->input('reason', 'Manual rollback requested by Night Auditor'));
        $today = date('Y-m-d');

        $audit = DB::table('night_audits')->where('tenant_id', $tenantId)->where('business_date', $today)->first();
        if (! $audit) {
            return response()->json(['message' => 'No active night audit found.'], 404);
        }

        DB::transaction(function () use ($tenantId, $audit, $reason, $user): void {
            DB::table('night_audits')->where('id', $audit->id)->update([
                'status' => 'rolled_back',
                'rollback_reason' => $reason,
                'updated_at' => now(),
            ]);
            DB::table('night_audit_steps')
                ->where('night_audit_id', $audit->id)
                ->where('step_order', '>', 1)
                ->update(['status' => 'pending', 'completed_at' => null, 'updated_at' => now()]);
            DB::table('period_locks')
                ->where('tenant_id', $tenantId)
                ->where('business_date', $audit->business_date)
                ->update(['is_locked' => false, 'unlocked_by' => $user->name, 'unlock_reason' => $reason, 'updated_at' => now()]);

            $this->doubleEntry->logAudit($tenantId, $user, 'night_audit.rolled_back', 'night_audit', $audit->business_date, "Rolled back Night Audit: {$reason}");
        });

        return $this->nightAudit($request);
    }

    /**
     * GET /api/v1/finance/daily-revenue
     */
    public function dailyRevenue(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $todayRows = DB::table('daily_revenue_snapshots')->where('tenant_id', $tenantId)->where('business_date', $today)->get();
        $yesterdayRows = DB::table('daily_revenue_snapshots')->where('tenant_id', $tenantId)->where('business_date', $yesterday)->get();

        return response()->json([
            'business_date' => $today,
            'today_net_cents' => (int) $todayRows->sum('net_amount_cents'),
            'today_sc_cents' => (int) $todayRows->sum('service_charge_cents'),
            'today_vat_cents' => (int) $todayRows->sum('vat_cents'),
            'today_gross_cents' => (int) $todayRows->sum('gross_amount_cents'),
            'yesterday_gross_cents' => (int) $yesterdayRows->sum('gross_amount_cents'),
            'breakdown' => $todayRows,
        ]);
    }

    /**
     * GET /api/v1/finance/gl — COA, Cost Centers, Fiscal Periods, Journals & Trial Balance
     */
    public function generalLedger(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $accounts = DB::table('chart_of_accounts as coa')
            ->join('account_groups as ag', 'ag.id', '=', 'coa.group_id')
            ->where('coa.tenant_id', $tenantId)
            ->select('coa.*', 'ag.name as group_name', 'ag.category')
            ->orderBy('coa.code')
            ->get();

        $balances = DB::table('journal_lines')
            ->where('tenant_id', $tenantId)
            ->select('account_id', DB::raw('COALESCE(SUM(debit_cents), 0) as total_debit'), DB::raw('COALESCE(SUM(credit_cents), 0) as total_credit'))
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $trialBalance = $accounts->map(function ($acct) use ($balances) {
            $bal = $balances->get($acct->id);
            $dr = (int) ($bal->total_debit ?? 0);
            $cr = (int) ($bal->total_credit ?? 0);

            return [
                'id' => $acct->id,
                'code' => $acct->code,
                'name' => $acct->name,
                'account_type' => $acct->account_type,
                'usali_category' => $acct->usali_category,
                'group_name' => $acct->group_name,
                'debit_cents' => $dr,
                'credit_cents' => $cr,
                'net_cents' => $acct->normal_balance === 'debit' ? ($dr - $cr) : ($cr - $dr),
            ];
        });

        $journals = DB::table('journal_entries')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $costCenters = DB::table('cost_centers')->where('tenant_id', $tenantId)->get();
        $periods = DB::table('fiscal_periods')->where('tenant_id', $tenantId)->orderByDesc('code')->get();

        return response()->json([
            'accounts' => $accounts,
            'trial_balance' => $trialBalance,
            'journals' => $journals,
            'cost_centers' => $costCenters,
            'fiscal_periods' => $periods,
            'totals' => [
                'total_debit_cents' => (int) $trialBalance->sum('debit_cents'),
                'total_credit_cents' => (int) $trialBalance->sum('credit_cents'),
            ],
        ]);
    }

    /**
     * POST /api/v1/finance/gl/journals — Post Double-Entry Manual Journal
     */
    public function createJournal(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $validated = $request->validate([
            'business_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'attachment_url' => ['nullable', 'string', 'max:255'],
            'currency' => ['nullable', 'string', 'size:3'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.0001'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer'],
            'lines.*.cost_center_id' => ['nullable', 'integer'],
            'lines.*.debit_cents' => ['required', 'integer', 'min:0'],
            'lines.*.credit_cents' => ['required', 'integer', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $entry = $this->doubleEntry->postJournal($tenantId, $validated, $user);

            return response()->json(['entry' => $entry], 201);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/v1/finance/gl/journals/{id}/reverse
     */
    public function reverseJournal(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $reason = trim((string) $request->input('reason', 'Correction via reversal entry'));

        try {
            $reversing = $this->doubleEntry->reverseJournal($tenantId, $id, $reason, $user);

            return response()->json(['reversing_entry' => $reversing]);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * GET /api/v1/finance/ar-ap
     */
    public function arAp(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $cityLedger = DB::table('city_ledger_accounts')->where('tenant_id', $tenantId)->get();
        $arInvoices = DB::table('ar_invoices')->where('tenant_id', $tenantId)->orderByDesc('id')->get();
        $suppliers = DB::table('suppliers')->where('tenant_id', $tenantId)->get();
        $apBills = DB::table('ap_bills as b')
            ->join('suppliers as s', 's.id', '=', 'b.supplier_id')
            ->where('b.tenant_id', $tenantId)
            ->select('b.*', 's.name as supplier_name', 's.code as supplier_code')
            ->orderByDesc('b.id')
            ->get();

        return response()->json([
            'city_ledger' => $cityLedger,
            'ar_invoices' => $arInvoices,
            'suppliers' => $suppliers,
            'ap_bills' => $apBills,
        ]);
    }

    /**
     * POST /api/v1/finance/ap/bills/{id}/pay — Enforces 3-way match before payment
     */
    public function payApBill(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $bill = DB::table('ap_bills')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $bill) {
            return response()->json(['message' => 'AP bill not found.'], 404);
        }
        if (! $bill->three_way_matched) {
            return response()->json(['message' => 'Cannot pay AP bill before 3-way match (PO + GRN + Bill).'], 422);
        }
        if ($bill->status === 'paid') {
            return response()->json(['message' => 'Bill is already paid.'], 422);
        }

        DB::table('ap_bills')->where('id', $id)->update([
            'paid_cents' => $bill->total_cents,
            'status' => 'paid',
            'updated_at' => now(),
        ]);

        $this->doubleEntry->logAudit($tenantId, $user, 'ap.bill_paid', 'ap_bill', $bill->bill_no, "Paid supplier bill {$bill->bill_no} (3-way matched)");

        return $this->arAp($request);
    }

    /**
     * GET /api/v1/finance/cash-bank
     */
    public function cashBank(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $accounts = DB::table('bank_accounts')->where('tenant_id', $tenantId)->get();
        $transactions = DB::table('bank_transactions as t')
            ->join('bank_accounts as b', 'b.id', '=', 't.bank_account_id')
            ->where('t.tenant_id', $tenantId)
            ->select('t.*', 'b.account_name', 'b.bank_name')
            ->orderByDesc('t.id')
            ->get();

        return response()->json([
            'bank_accounts' => $accounts,
            'transactions' => $transactions,
        ]);
    }

    /**
     * POST /api/v1/finance/cash-bank/transactions/{id}/reconcile
     */
    public function reconcileTransaction(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $txn = DB::table('bank_transactions')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $txn) {
            return response()->json(['message' => 'Bank transaction not found.'], 404);
        }

        DB::transaction(function () use ($tenantId, $txn, $user): void {
            DB::table('bank_transactions')->where('id', $txn->id)->update(['reconciled' => true, 'updated_at' => now()]);
            $unrec = DB::table('bank_transactions')->where('bank_account_id', $txn->bank_account_id)->where('reconciled', false)->count();
            DB::table('bank_accounts')->where('id', $txn->bank_account_id)->update(['unreconciled_count' => $unrec, 'updated_at' => now()]);
            $this->doubleEntry->logAudit($tenantId, $user, 'bank.reconciled', 'bank_transaction', $txn->reference, "Reconciled {$txn->reference} ({$txn->channel})");
        });

        return $this->cashBank($request);
    }

    /**
     * GET /api/v1/finance/vat-mushak
     */
    public function vatMushak(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'tax_codes' => DB::table('tax_codes')->where('tenant_id', $tenantId)->get(),
            'mushak_forms' => DB::table('mushak_forms')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    /**
     * GET /api/v1/finance/budget-assets
     */
    public function budgetAssets(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'budgets' => DB::table('finance_budgets')->where('tenant_id', $tenantId)->get(),
            'fixed_assets' => DB::table('fixed_assets')->where('tenant_id', $tenantId)->get(),
        ]);
    }

    /**
     * GET /api/v1/finance/statements — USALI P&L, Balance Sheet & KPIs
     */
    public function statements(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $lines = DB::table('journal_lines as jl')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 'jl.account_id')
            ->where('jl.tenant_id', $tenantId)
            ->select(
                'coa.code',
                'coa.name',
                'coa.account_type',
                'coa.normal_balance',
                'coa.usali_category',
                DB::raw('COALESCE(SUM(jl.debit_cents), 0) as dr'),
                DB::raw('COALESCE(SUM(jl.credit_cents), 0) as cr'),
            )
            ->groupBy('coa.code', 'coa.name', 'coa.account_type', 'coa.normal_balance', 'coa.usali_category')
            ->orderBy('coa.code')
            ->get();

        $totalRevenue = 0;
        $totalExpense = 0;
        $totalAssets = 0;
        $totalLiabilities = 0;
        $totalEquity = 0;

        foreach ($lines as $row) {
            $bal = $row->normal_balance === 'debit' ? ((int) $row->dr - (int) $row->cr) : ((int) $row->cr - (int) $row->dr);
            match ($row->account_type) {
                'revenue' => $totalRevenue += $bal,
                'expense' => $totalExpense += $bal,
                'asset' => $totalAssets += $bal,
                'liability' => $totalLiabilities += $bal,
                'equity' => $totalEquity += $bal,
                default => null,
            };
        }

        $gop = $totalRevenue - $totalExpense;

        return response()->json([
            'usali_pnl' => [
                'total_revenue_cents' => $totalRevenue,
                'total_expense_cents' => $totalExpense,
                'gop_cents' => $gop,
                'gop_margin_pct' => $totalRevenue > 0 ? round(($gop / $totalRevenue) * 100, 1) : 0,
            ],
            'balance_sheet' => [
                'total_assets_cents' => $totalAssets,
                'total_liabilities_cents' => $totalLiabilities,
                'total_equity_cents' => $totalEquity + $gop,
            ],
            'lines' => $lines,
        ]);
    }

    /**
     * GET /api/v1/finance/approvals
     */
    public function approvals(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'approvals' => DB::table('finance_approvals')->where('tenant_id', $tenantId)->orderByDesc('id')->get(),
        ]);
    }

    /**
     * POST /api/v1/finance/approvals/{id}/decide — Enforces no self-approval
     */
    public function decideApproval(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $decision = $request->input('decision');
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            return response()->json(['message' => 'Decision must be approved or rejected.'], 422);
        }

        $req = DB::table('finance_approvals')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $req) {
            return response()->json(['message' => 'Approval request not found.'], 404);
        }

        if ($req->requested_by_id !== null && (int) $req->requested_by_id === (int) $user->id) {
            return response()->json(['message' => 'Self-approval is prohibited by internal control policy.'], 403);
        }

        DB::table('finance_approvals')->where('id', $id)->update([
            'status' => $decision,
            'approved_by_id' => $user->id,
            'approved_by_name' => $user->name,
            'decision_note' => trim((string) $request->input('note', '')),
            'decided_at' => now(),
            'updated_at' => now(),
        ]);

        $this->doubleEntry->logAudit($tenantId, $user, "approval.{$decision}", 'approval_request', $req->reference_no, "{$decision} {$req->request_type} {$req->reference_no}");

        return $this->approvals($request);
    }

    /**
     * GET /api/v1/finance/audit-logs
     */
    public function auditLogs(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'logs' => DB::table('finance_audit_logs')->where('tenant_id', $tenantId)->orderByDesc('id')->limit(60)->get(),
        ]);
    }
}
