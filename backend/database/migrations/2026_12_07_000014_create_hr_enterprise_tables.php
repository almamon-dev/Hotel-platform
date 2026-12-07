<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Positions & Grades
        if (! Schema::hasTable('positions')) {
            Schema::create('positions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
                $table->string('title', 100);
                $table->string('grade_code', 16)->default('G-04');
                $table->unsignedSmallInteger('approved_headcount')->default(5);
                $table->timestamps();
            });
        }

        // 2. Employees (Unique emp_code, never deleted — only separated/inactive)
        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
                $table->foreignId('position_id')->nullable()->constrained('positions')->nullOnDelete();
                $table->string('emp_code', 24);
                $table->string('full_name', 120);
                $table->string('email', 120)->nullable();
                $table->string('phone', 32)->nullable();
                $table->string('nid_number', 32)->nullable();
                $table->date('date_of_birth')->nullable();
                $table->string('employment_type', 24)->default('permanent'); // permanent, contract, casual, intern, daily_wage
                $table->date('joining_date');
                $table->date('probation_end_date')->nullable();
                $table->date('contract_end_date')->nullable();
                $table->string('manager_name', 100)->nullable();
                $table->string('bank_account', 48)->nullable();
                $table->string('mfs_wallet', 32)->nullable();
                $table->string('tin_no', 32)->nullable();
                $table->string('access_level', 32)->default('standard'); // standard, kitchen_store, cash_room, all_areas, revoked
                $table->string('status', 20)->default('active'); // active, probation, separated, inactive
                $table->timestamps();
                $table->unique(['tenant_id', 'emp_code']);
            });
        }

        // 3. Salary Structures (Integer Minor Units / Paisa)
        if (! Schema::hasTable('salary_structures')) {
            Schema::create('salary_structures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->unsignedBigInteger('basic_cents');
                $table->unsignedBigInteger('house_rent_cents')->default(0);
                $table->unsignedBigInteger('medical_cents')->default(0);
                $table->unsignedBigInteger('conveyance_cents')->default(0);
                $table->unsignedBigInteger('gross_cents');
                $table->date('effective_from');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. Shifts & Rosters
        if (! Schema::hasTable('shifts')) {
            Schema::create('shifts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 16);
                $table->string('name', 64);
                $table->string('shift_type', 24); // morning, afternoon, night, split
                $table->string('start_time', 8);
                $table->string('end_time', 8);
                $table->unsignedTinyInteger('grace_minutes')->default(15);
                $table->decimal('duration_hours', 4, 2)->default(8.00);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        if (! Schema::hasTable('roster_entries')) {
            Schema::create('roster_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
                $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
                $table->date('roster_date')->index();
                $table->string('status', 24)->default('scheduled'); // scheduled, swapped, cancelled_by_leave
                $table->boolean('published')->default(true);
                $table->timestamps();
            });
        }

        // 5. Attendance & Overtime
        if (! Schema::hasTable('attendance_logs')) {
            Schema::create('attendance_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
                $table->date('work_date')->index();
                $table->string('source', 24)->default('biometric'); // biometric, rfid, mobile_geo, manual
                $table->string('check_in', 8)->nullable();
                $table->string('check_out', 8)->nullable();
                $table->unsignedSmallInteger('late_minutes')->default(0);
                $table->decimal('overtime_hours', 5, 2)->default(0.00);
                $table->boolean('overtime_approved')->default(false);
                $table->string('status', 24)->default('present'); // present, late, absent, on_leave, missed_punch
                $table->timestamps();
            });
        }

        // 6. Leave Types, Balances & Requests
        if (! Schema::hasTable('leave_types')) {
            Schema::create('leave_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('code', 16); // CL, SL, AL, ML, PL, HL, LWP
                $table->string('name', 64);
                $table->unsignedSmallInteger('annual_quota')->default(10);
                $table->boolean('is_paid')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        if (! Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
                $table->date('start_date');
                $table->date('end_date');
                $table->decimal('days', 5, 1);
                $table->string('reason', 255);
                $table->unsignedBigInteger('requested_by_user_id')->nullable();
                $table->unsignedBigInteger('approved_by_user_id')->nullable();
                $table->string('approved_by_name', 100)->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->timestamps();
            });
        }

        // 7. Payroll Runs & Payslips (Locked after approval, links to Finance Journal)
        if (! Schema::hasTable('payroll_runs')) {
            Schema::create('payroll_runs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('period_code', 16); // e.g. 2026-12
                $table->string('run_no', 32);
                $table->date('pay_date');
                $table->unsignedInteger('employee_count')->default(0);
                $table->unsignedBigInteger('total_gross_cents')->default(0);
                $table->unsignedBigInteger('total_overtime_cents')->default(0);
                $table->unsignedBigInteger('total_service_charge_cents')->default(0);
                $table->unsignedBigInteger('total_deductions_cents')->default(0);
                $table->unsignedBigInteger('total_net_cents')->default(0);
                $table->string('finance_journal_ref', 32)->nullable();
                $table->string('status', 24)->default('attendance_locked'); // draft, attendance_locked, approved, paid
                $table->string('approved_by_name', 100)->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'period_code']);
            });
        }

        if (! Schema::hasTable('payslips')) {
            Schema::create('payslips', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->unsignedBigInteger('gross_cents');
                $table->unsignedBigInteger('overtime_cents')->default(0);
                $table->unsignedBigInteger('service_charge_cents')->default(0);
                $table->unsignedBigInteger('ait_tax_cents')->default(0);
                $table->unsignedBigInteger('pf_deduction_cents')->default(0);
                $table->unsignedBigInteger('late_advance_deduction_cents')->default(0);
                $table->unsignedBigInteger('net_pay_cents');
                $table->timestamps();
            });
        }

        // 8. Recruitment, Training/Certifications, Performance, Discipline & Welfare
        if (! Schema::hasTable('job_postings')) {
            Schema::create('job_postings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
                $table->string('title', 120);
                $table->unsignedTinyInteger('openings')->default(1);
                $table->unsignedSmallInteger('applicants_count')->default(0);
                $table->string('status', 24)->default('open'); // open, interviewing, offered, closed
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('certifications')) {
            Schema::create('certifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('cert_name', 100); // Food Safety, Fire Drill, Lifeguard, Bartender License
                $table->date('issued_date');
                $table->date('expiry_date')->index();
                $table->string('status', 20)->default('valid'); // valid, expiring_soon, expired
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('disciplinary_cases')) {
            Schema::create('disciplinary_cases', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('case_type', 32); // warning, show_cause, grievance, safety
                $table->string('title', 160);
                $table->string('status', 24)->default('open'); // open, under_review, resolved
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('hr_audit_logs')) {
            Schema::create('hr_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('actor_name', 100);
                $table->string('action', 64);
                $table->string('entity_type', 48);
                $table->string('entity_ref', 64)->nullable();
                $table->string('summary', 255);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_audit_logs');
        Schema::dropIfExists('disciplinary_cases');
        Schema::dropIfExists('certifications');
        Schema::dropIfExists('job_postings');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('attendance_logs');
        Schema::dropIfExists('roster_entries');
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');
    }
};

