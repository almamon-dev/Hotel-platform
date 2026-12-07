<?php

namespace App\Modules\HrWorkforce\Services;

use Illuminate\Support\Facades\DB;

class HrBootstrap
{
    public static function ensureInitialized(int $tenantId): void
    {
        if (DB::table('employees')->where('tenant_id', $tenantId)->exists()) {
            return;
        }

        DB::transaction(function () use ($tenantId): void {
            $now = now();
            $today = date('Y-m-d');

            $depts = DB::table('departments')->where('tenant_id', $tenantId)->get();
            if ($depts->isEmpty()) {
                $deptId = DB::table('departments')->insertGetId([
                    'tenant_id' => $tenantId, 'name' => 'Front Desk', 'cost_center_code' => 'CC-100', 'head_name' => 'Front Office Manager', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
                ]);
                $depts = collect([DB::table('departments')->where('id', $deptId)->first()]);
            }

            $deptFront = $depts->firstWhere('name', 'Front Desk') ?? $depts->first();
            $deptFb = $depts->firstWhere('name', 'Food & Beverage') ?? $depts->first();
            $deptHk = $depts->firstWhere('name', 'Housekeeping & Maintenance') ?? $depts->first();

            // 1. Positions
            $posGsa = DB::table('positions')->insertGetId(['tenant_id' => $tenantId, 'department_id' => $deptFront->id, 'title' => 'Guest Service Agent', 'grade_code' => 'G-04', 'approved_headcount' => 12, 'created_at' => $now, 'updated_at' => $now]);
            $posChef = DB::table('positions')->insertGetId(['tenant_id' => $tenantId, 'department_id' => $deptFb->id, 'title' => 'Sous Chef & Bartender', 'grade_code' => 'G-06', 'approved_headcount' => 10, 'created_at' => $now, 'updated_at' => $now]);
            $posHk = DB::table('positions')->insertGetId(['tenant_id' => $tenantId, 'department_id' => $deptHk->id, 'title' => 'Room Attendant', 'grade_code' => 'G-03', 'approved_headcount' => 18, 'created_at' => $now, 'updated_at' => $now]);

            // 2. Shifts
            $shMorning = DB::table('shifts')->insertGetId(['tenant_id' => $tenantId, 'code' => 'SH-AM', 'name' => 'Morning Shift (07:00–15:00)', 'shift_type' => 'morning', 'start_time' => '07:00', 'end_time' => '15:00', 'grace_minutes' => 15, 'duration_hours' => 8.0, 'created_at' => $now, 'updated_at' => $now]);
            $shEvening = DB::table('shifts')->insertGetId(['tenant_id' => $tenantId, 'code' => 'SH-PM', 'name' => 'Evening Shift (15:00–23:00)', 'shift_type' => 'afternoon', 'start_time' => '15:00', 'end_time' => '23:00', 'grace_minutes' => 15, 'duration_hours' => 8.0, 'created_at' => $now, 'updated_at' => $now]);
            $shNight = DB::table('shifts')->insertGetId(['tenant_id' => $tenantId, 'code' => 'SH-NT', 'name' => 'Night Audit Shift (23:00–07:00)', 'shift_type' => 'night', 'start_time' => '23:00', 'end_time' => '07:00', 'grace_minutes' => 10, 'duration_hours' => 8.0, 'created_at' => $now, 'updated_at' => $now]);

            // 3. Employees (Permanent, Contract, Probation)
            $empRows = [
                ['code' => 'EMP-1001', 'name' => 'Nadia Rahman', 'dept' => $deptFront->id, 'pos' => $posGsa, 'type' => 'permanent', 'dob' => $today, 'join' => '2024-03-01', 'prob' => null, 'contract' => null, 'basic' => 3500000, 'gross' => 5200000, 'access' => 'all_areas', 'status' => 'active'],
                ['code' => 'EMP-1002', 'name' => 'Tariq Mahmud', 'dept' => $deptFb->id, 'pos' => $posChef, 'type' => 'permanent', 'dob' => '1992-05-14', 'join' => '2023-11-10', 'prob' => null, 'contract' => null, 'basic' => 4500000, 'gross' => 6800000, 'access' => 'kitchen_store', 'status' => 'active'],
                ['code' => 'EMP-1003', 'name' => 'Sumaiya Akter', 'dept' => $deptHk->id, 'pos' => $posHk, 'type' => 'contract', 'dob' => '1996-08-22', 'join' => '2026-09-15', 'prob' => date('Y-m-d', strtotime('+8 days')), 'contract' => date('Y-m-d', strtotime('+20 days')), 'basic' => 1800000, 'gross' => 2600000, 'access' => 'standard', 'status' => 'probation'],
                ['code' => 'EMP-1004', 'name' => 'Rafiqul Islam', 'dept' => $deptFront->id, 'pos' => $posGsa, 'type' => 'permanent', 'dob' => '1990-01-19', 'join' => '2022-06-01', 'prob' => null, 'contract' => null, 'basic' => 3200000, 'gross' => 4800000, 'access' => 'cash_room', 'status' => 'active'],
            ];

            $empIds = [];
            foreach ($empRows as $idx => $e) {
                $empId = DB::table('employees')->insertGetId([
                    'tenant_id' => $tenantId,
                    'department_id' => $e['dept'],
                    'position_id' => $e['pos'],
                    'emp_code' => $e['code'],
                    'full_name' => $e['name'],
                    'email' => strtolower(str_replace(' ', '.', $e['name'])).'@hotel.test',
                    'phone' => '+88017110000'.($idx + 10),
                    'nid_number' => '199248102938'.$idx,
                    'date_of_birth' => $e['dob'],
                    'employment_type' => $e['type'],
                    'joining_date' => $e['join'],
                    'probation_end_date' => $e['prob'],
                    'contract_end_date' => $e['contract'],
                    'manager_name' => 'Department Head',
                    'bank_account' => 'BRAC-1501-998'.$idx,
                    'mfs_wallet' => '017110000'.($idx + 10),
                    'tin_no' => '4819203812'.$idx,
                    'access_level' => $e['access'],
                    'status' => $e['status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $empIds[$e['code']] = $empId;

                DB::table('salary_structures')->insert([
                    'tenant_id' => $tenantId,
                    'employee_id' => $empId,
                    'basic_cents' => $e['basic'],
                    'house_rent_cents' => (int) round($e['basic'] * 0.30),
                    'medical_cents' => (int) round($e['basic'] * 0.10),
                    'conveyance_cents' => $e['gross'] - $e['basic'] - (int) round($e['basic'] * 0.40),
                    'gross_cents' => $e['gross'],
                    'effective_from' => $e['join'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 4. Roster & Attendance for Today
            DB::table('roster_entries')->insert([
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1001'], 'department_id' => $deptFront->id, 'shift_id' => $shMorning, 'roster_date' => $today, 'status' => 'scheduled', 'published' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1002'], 'department_id' => $deptFb->id, 'shift_id' => $shEvening, 'roster_date' => $today, 'status' => 'scheduled', 'published' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1003'], 'department_id' => $deptHk->id, 'shift_id' => $shMorning, 'roster_date' => $today, 'status' => 'scheduled', 'published' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1004'], 'department_id' => $deptFront->id, 'shift_id' => $shNight, 'roster_date' => $today, 'status' => 'scheduled', 'published' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('attendance_logs')->insert([
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1001'], 'shift_id' => $shMorning, 'work_date' => $today, 'source' => 'biometric', 'check_in' => '06:58', 'check_out' => null, 'late_minutes' => 0, 'overtime_hours' => 1.5, 'overtime_approved' => true, 'status' => 'present', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1002'], 'shift_id' => $shEvening, 'work_date' => $today, 'source' => 'rfid', 'check_in' => '15:24', 'check_out' => null, 'late_minutes' => 24, 'overtime_hours' => 2.0, 'overtime_approved' => true, 'status' => 'late', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1003'], 'shift_id' => $shMorning, 'work_date' => $today, 'source' => 'mobile_geo', 'check_in' => null, 'check_out' => null, 'late_minutes' => 0, 'overtime_hours' => 0, 'overtime_approved' => false, 'status' => 'absent', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1004'], 'shift_id' => $shNight, 'work_date' => $today, 'source' => 'biometric', 'check_in' => '22:55', 'check_out' => null, 'late_minutes' => 0, 'overtime_hours' => 0, 'overtime_approved' => false, 'status' => 'present', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 5. Leave Types & Requests
            $ltCasual = DB::table('leave_types')->insertGetId(['tenant_id' => $tenantId, 'code' => 'CL', 'name' => 'Casual Leave', 'annual_quota' => 10, 'is_paid' => true, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('leave_types')->insert([
                ['tenant_id' => $tenantId, 'code' => 'SL', 'name' => 'Sick Leave', 'annual_quota' => 14, 'is_paid' => true, 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'code' => 'AL', 'name' => 'Annual / Earned Leave', 'annual_quota' => 18, 'is_paid' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('leave_requests')->insert([
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1003'], 'leave_type_id' => $ltCasual, 'start_date' => $today, 'end_date' => date('Y-m-d', strtotime('+1 day')), 'days' => 2.0, 'reason' => 'Family medical emergency', 'requested_by_user_id' => 99903, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
            ]);

            // 6. Current Month Payroll Run & Payslips
            $grossTotal = 5200000 + 6800000 + 2600000 + 4800000;
            $scTotal = 1600000;
            $otTotal = 350000;
            $dedTotal = 1450000;
            $netTotal = $grossTotal + $scTotal + $otTotal - $dedTotal;

            $runId = DB::table('payroll_runs')->insertGetId([
                'tenant_id' => $tenantId,
                'period_code' => date('Y-m'),
                'run_no' => 'PAY-'.date('Ym').'-01',
                'pay_date' => date('Y-m-t'),
                'employee_count' => 4,
                'total_gross_cents' => $grossTotal,
                'total_overtime_cents' => $otTotal,
                'total_service_charge_cents' => $scTotal,
                'total_deductions_cents' => $dedTotal,
                'total_net_cents' => $netTotal,
                'status' => 'attendance_locked',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($empIds as $code => $eid) {
                $sal = DB::table('salary_structures')->where('employee_id', $eid)->first();
                $g = (int) $sal->gross_cents;
                $sc = 400000;
                $ot = $code === 'EMP-1002' ? 200000 : ($code === 'EMP-1001' ? 150000 : 0);
                $pf = (int) round($sal->basic_cents * 0.05);
                $ait = (int) round($g * 0.03);
                DB::table('payslips')->insert([
                    'tenant_id' => $tenantId,
                    'payroll_run_id' => $runId,
                    'employee_id' => $eid,
                    'gross_cents' => $g,
                    'overtime_cents' => $ot,
                    'service_charge_cents' => $sc,
                    'ait_tax_cents' => $ait,
                    'pf_deduction_cents' => $pf,
                    'late_advance_deduction_cents' => 0,
                    'net_pay_cents' => $g + $sc + $ot - $pf - $ait,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 7. Recruitment, Certifications & Discipline
            DB::table('job_postings')->insert([
                ['tenant_id' => $tenantId, 'department_id' => $deptFront->id, 'title' => 'Night Auditor & Front Desk Executive', 'openings' => 2, 'applicants_count' => 14, 'status' => 'interviewing', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'department_id' => $deptFb->id, 'title' => 'Certified Bartender (Mixology)', 'openings' => 1, 'applicants_count' => 8, 'status' => 'open', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('certifications')->insert([
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1002'], 'cert_name' => 'HACCP Food Safety & Hygiene', 'issued_date' => '2025-12-15', 'expiry_date' => date('Y-m-d', strtotime('+10 days')), 'status' => 'expiring_soon', 'created_at' => $now, 'updated_at' => $now],
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1001'], 'cert_name' => 'Fire Safety & First Aid', 'issued_date' => '2026-06-01', 'expiry_date' => '2027-06-01', 'status' => 'valid', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('disciplinary_cases')->insert([
                ['tenant_id' => $tenantId, 'employee_id' => $empIds['EMP-1002'], 'case_type' => 'warning', 'title' => 'Repeated late check-in (>20 mins)', 'status' => 'under_review', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('hr_audit_logs')->insert([
                ['tenant_id' => $tenantId, 'actor_name' => 'HR Engine', 'action' => 'bootstrap.seeded', 'entity_type' => 'hr', 'entity_ref' => date('Y-m'), 'summary' => 'Initialized Employees, Shifts, Attendance, Leave, Payroll & Compliance.', 'created_at' => $now],
            ]);
        });
    }
}

