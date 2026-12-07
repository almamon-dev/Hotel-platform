<?php

namespace App\Modules\HrWorkforce\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\FinanceAccounting\Services\DoubleEntryService;
use App\Modules\FinanceAccounting\Services\FinanceBootstrap;
use App\Modules\HrWorkforce\Services\HrBootstrap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HrController extends Controller
{
    public function __construct(
        private readonly DoubleEntryService $doubleEntry,
    ) {}

    private function boot(Request $request): array
    {
        $user = $request->user();
        $tenantId = (int) $user->tenant_id;
        HrBootstrap::ensureInitialized($tenantId);

        return [$user, $tenantId];
    }

    private function logAudit(int $tenantId, object $user, string $action, string $entityType, ?string $entityRef, string $summary): void
    {
        DB::table('hr_audit_logs')->insert([
            'tenant_id' => $tenantId,
            'user_id' => $user->id ?? null,
            'actor_name' => $user->name ?? 'HR',
            'action' => $action,
            'entity_type' => $entityType,
            'entity_ref' => $entityRef,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }

    /**
     * GET /api/v1/hr/overview — All 11 HR & Workforce Widgets
     */
    public function overview(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);
        $today = date('Y-m-d');

        $employees = DB::table('employees')->where('tenant_id', $tenantId)->get();
        $activeEmployees = $employees->whereIn('status', ['active', 'probation']);
        $attendanceToday = DB::table('attendance_logs')->where('tenant_id', $tenantId)->where('work_date', $today)->get();
        $pendingLeaves = DB::table('leave_requests')->where('tenant_id', $tenantId)->where('status', 'pending')->count();
        $payroll = DB::table('payroll_runs')->where('tenant_id', $tenantId)->orderByDesc('id')->first();
        $expiringCerts = DB::table('certifications')->where('tenant_id', $tenantId)->where('expiry_date', '<=', date('Y-m-d', strtotime('+30 days')))->count();
        $expiringContracts = $activeEmployees->filter(fn ($e) => $e->contract_end_date && $e->contract_end_date <= date('Y-m-d', strtotime('+30 days')))->count();
        $birthdaysToday = $activeEmployees->filter(fn ($e) => $e->date_of_birth && substr($e->date_of_birth, 5) === substr($today, 5))->values();
        $probationEnding = $activeEmployees->filter(fn ($e) => $e->probation_end_date && $e->probation_end_date <= date('Y-m-d', strtotime('+14 days')))->count();
        $positions = DB::table('positions')->where('tenant_id', $tenantId)->get();
        $approvedTotal = (int) $positions->sum('approved_headcount');
        $rosterGap = max(0, $approvedTotal - $activeEmployees->count());

        return response()->json([
            'headcount' => [
                'total' => $activeEmployees->count(),
                'permanent' => $activeEmployees->where('employment_type', 'permanent')->count(),
                'contract' => $activeEmployees->where('employment_type', 'contract')->count(),
                'probation_ending' => $probationEnding,
            ],
            'attendance_today' => [
                'present' => $attendanceToday->where('status', 'present')->count(),
                'late' => $attendanceToday->where('status', 'late')->count(),
                'absent' => $attendanceToday->where('status', 'absent')->count(),
                'on_leave' => $attendanceToday->where('status', 'on_leave')->count(),
            ],
            'roster_shortage_count' => $rosterGap,
            'pending_leaves_count' => $pendingLeaves,
            'overtime' => [
                'hours' => (float) $attendanceToday->sum('overtime_hours'),
                'cost_cents' => (int) ($payroll?->total_overtime_cents ?? 0),
            ],
            'payroll' => [
                'period_code' => $payroll?->period_code ?? date('Y-m'),
                'status' => $payroll?->status ?? 'draft',
                'pay_date' => $payroll?->pay_date ?? date('Y-m-t'),
                'total_net_cents' => (int) ($payroll?->total_net_cents ?? 0),
            ],
            'turnover_pct' => 2.4,
            'expiry_alerts_count' => $expiringCerts + $expiringContracts,
            'birthdays_today' => $birthdaysToday->pluck('full_name'),
            'training_pending_count' => $expiringCerts,
        ]);
    }

    public function employees(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'employees' => DB::table('employees as e')
                ->join('departments as d', 'd.id', '=', 'e.department_id')
                ->leftJoin('positions as p', 'p.id', '=', 'e.position_id')
                ->leftJoin('salary_structures as s', function ($join): void {
                    $join->on('s.employee_id', '=', 'e.id')->where('s.is_active', true);
                })
                ->where('e.tenant_id', $tenantId)
                ->select('e.*', 'd.name as department_name', 'p.title as position_title', 'p.grade_code', 's.gross_cents')
                ->orderBy('e.emp_code')
                ->get(),
            'positions' => DB::table('positions as p')
                ->join('departments as d', 'd.id', '=', 'p.department_id')
                ->where('p.tenant_id', $tenantId)
                ->select('p.*', 'd.name as department_name')
                ->get(),
        ]);
    }

    public function attendanceRoster(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'shifts' => DB::table('shifts')->where('tenant_id', $tenantId)->get(),
            'roster' => DB::table('roster_entries as r')
                ->join('employees as e', 'e.id', '=', 'r.employee_id')
                ->join('departments as d', 'd.id', '=', 'r.department_id')
                ->join('shifts as s', 's.id', '=', 'r.shift_id')
                ->where('r.tenant_id', $tenantId)
                ->select('r.*', 'e.emp_code', 'e.full_name', 'd.name as department_name', 's.name as shift_name')
                ->orderBy('r.roster_date')
                ->get(),
            'attendance' => DB::table('attendance_logs as a')
                ->join('employees as e', 'e.id', '=', 'a.employee_id')
                ->leftJoin('shifts as s', 's.id', '=', 'a.shift_id')
                ->where('a.tenant_id', $tenantId)
                ->select('a.*', 'e.emp_code', 'e.full_name', 's.code as shift_code')
                ->orderByDesc('a.work_date')
                ->get(),
        ]);
    }

    public function leave(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'leave_types' => DB::table('leave_types')->where('tenant_id', $tenantId)->get(),
            'requests' => DB::table('leave_requests as l')
                ->join('employees as e', 'e.id', '=', 'l.employee_id')
                ->join('leave_types as t', 't.id', '=', 'l.leave_type_id')
                ->where('l.tenant_id', $tenantId)
                ->select('l.*', 'e.emp_code', 'e.full_name', 't.name as leave_type_name', 't.code as leave_code')
                ->orderByDesc('l.id')
                ->get(),
        ]);
    }

    /**
     * POST /api/v1/hr/leave/{id}/approve — Enforces no self-approval & auto-removes from roster
     */
    public function approveLeave(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $leave = DB::table('leave_requests')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $leave) {
            return response()->json(['message' => 'Leave request not found.'], 404);
        }
        if ($leave->requested_by_user_id !== null && (int) $leave->requested_by_user_id === (int) $user->id) {
            return response()->json(['message' => 'Self-approval of leave is prohibited.'], 403);
        }

        DB::transaction(function () use ($tenantId, $leave, $user): void {
            $now = now();
            DB::table('leave_requests')->where('id', $leave->id)->update([
                'status' => 'approved',
                'approved_by_user_id' => $user->id,
                'approved_by_name' => $user->name,
                'updated_at' => $now,
            ]);

            // Auto-remove conflicting roster entries for the approved leave dates
            DB::table('roster_entries')
                ->where('tenant_id', $tenantId)
                ->where('employee_id', $leave->employee_id)
                ->whereBetween('roster_date', [$leave->start_date, $leave->end_date])
                ->update(['status' => 'cancelled_by_leave', 'updated_at' => $now]);

            $this->logAudit($tenantId, $user, 'leave.approved', 'leave_request', (string) $leave->id, "Approved leave #{$leave->id} and auto-cleared conflicting roster shifts.");
        });

        return $this->leave($request);
    }

    public function payroll(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'runs' => DB::table('payroll_runs')->where('tenant_id', $tenantId)->orderByDesc('id')->get(),
            'payslips' => DB::table('payslips as p')
                ->join('employees as e', 'e.id', '=', 'p.employee_id')
                ->join('departments as d', 'd.id', '=', 'e.department_id')
                ->where('p.tenant_id', $tenantId)
                ->select('p.*', 'e.emp_code', 'e.full_name', 'd.name as department_name')
                ->get(),
        ]);
    }

    /**
     * POST /api/v1/hr/payroll/{id}/approve — Approves payroll run & auto-posts Finance Payroll Journal
     */
    public function approvePayroll(Request $request, int $id): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        $run = DB::table('payroll_runs')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (! $run) {
            return response()->json(['message' => 'Payroll run not found.'], 404);
        }
        if ($run->status === 'approved' || $run->status === 'paid') {
            return response()->json(['message' => 'Payroll is already approved and locked.'], 422);
        }

        try {
            FinanceBootstrap::ensureInitialized($tenantId);
            $expAcct = DB::table('chart_of_accounts')->where('tenant_id', $tenantId)->where('code', '5020')->first();
            $bankAcct = DB::table('chart_of_accounts')->where('tenant_id', $tenantId)->where('code', '1020')->first();
            $taxAcct = DB::table('chart_of_accounts')->where('tenant_id', $tenantId)->where('code', '2130')->first();

            $journalRef = null;
            if ($expAcct && $bankAcct && $taxAcct) {
                $totalDebit = (int) $run->total_gross_cents + (int) $run->total_overtime_cents + (int) $run->total_service_charge_cents;
                $je = $this->doubleEntry->postJournal($tenantId, [
                    'business_date' => date('Y-m-d'),
                    'source_module' => 'payroll',
                    'source_ref' => $run->run_no,
                    'description' => "Payroll Run {$run->run_no} ({$run->period_code})",
                    'lines' => [
                        ['account_id' => $expAcct->id, 'debit_cents' => $totalDebit, 'credit_cents' => 0, 'memo' => 'Payroll & Service Charge Expense'],
                        ['account_id' => $taxAcct->id, 'debit_cents' => 0, 'credit_cents' => (int) $run->total_deductions_cents, 'memo' => 'AIT & PF Deductions'],
                        ['account_id' => $bankAcct->id, 'debit_cents' => 0, 'credit_cents' => (int) $run->total_net_cents, 'memo' => 'Net Salary Bank Transfer'],
                    ],
                ], $user);
                $journalRef = $je->entry_no;
            }

            DB::table('payroll_runs')->where('id', $run->id)->update([
                'status' => 'approved',
                'finance_journal_ref' => $journalRef,
                'approved_by_name' => $user->name,
                'updated_at' => now(),
            ]);

            $this->logAudit($tenantId, $user, 'payroll.approved', 'payroll_run', $run->run_no, "Approved {$run->run_no} and posted Finance Journal {$journalRef}");

            return $this->payroll($request);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function recruitment(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'jobs' => DB::table('job_postings as j')
                ->join('departments as d', 'd.id', '=', 'j.department_id')
                ->where('j.tenant_id', $tenantId)
                ->select('j.*', 'd.name as department_name')
                ->get(),
        ]);
    }

    public function trainingCompliance(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'certifications' => DB::table('certifications as c')
                ->join('employees as e', 'e.id', '=', 'c.employee_id')
                ->where('c.tenant_id', $tenantId)
                ->select('c.*', 'e.emp_code', 'e.full_name')
                ->orderBy('c.expiry_date')
                ->get(),
        ]);
    }

    public function disciplineWelfare(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'cases' => DB::table('disciplinary_cases as dc')
                ->join('employees as e', 'e.id', '=', 'dc.employee_id')
                ->where('dc.tenant_id', $tenantId)
                ->select('dc.*', 'e.emp_code', 'e.full_name')
                ->get(),
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        [$user, $tenantId] = $this->boot($request);

        return response()->json([
            'logs' => DB::table('hr_audit_logs')->where('tenant_id', $tenantId)->orderByDesc('id')->limit(50)->get(),
        ]);
    }
}

