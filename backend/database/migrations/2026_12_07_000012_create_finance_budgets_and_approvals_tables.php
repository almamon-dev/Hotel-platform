<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_budgets')) {
            Schema::create('finance_budgets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('fiscal_year', 10);
                $table->string('department', 64);
                $table->string('account_code', 24);
                $table->string('account_name', 120);
                $table->string('budget_type', 16)->default('opex'); // opex, capex
                $table->unsignedBigInteger('allocated_cents')->default(0);
                $table->unsignedBigInteger('actual_cents')->default(0);
                $table->string('status', 20)->default('approved');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_approvals')) {
            Schema::create('finance_approvals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->string('request_type', 32); // refund, adjustment, ap_bill, journal, write_off, discount
                $table->string('reference_no', 48);
                $table->string('title', 180);
                $table->unsignedBigInteger('amount_cents')->default(0);
                $table->string('tier', 32)->default('manager'); // supervisor, manager, controller, cfo
                $table->unsignedBigInteger('requested_by_id')->nullable();
                $table->string('requested_by_name', 100);
                $table->unsignedBigInteger('approved_by_id')->nullable();
                $table->string('approved_by_name', 100)->nullable();
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->string('decision_note', 255)->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_approvals');
        Schema::dropIfExists('finance_budgets');
    }
};

