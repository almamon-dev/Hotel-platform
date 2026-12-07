<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('room_number', 20);
            $table->string('type')->default('Deluxe');
            $table->unsignedTinyInteger('floor')->default(1);
            $table->unsignedTinyInteger('capacity')->default(2);
            $table->unsignedInteger('base_rate_cents')->default(12000);
            $table->string('status')->default('available'); // available, occupied, cleaning, maintenance
            $table->timestamps();

            $table->unique(['tenant_id', 'room_number']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('guest_name');
            $table->string('guest_email')->nullable();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedInteger('total_cents')->default(0);
            $table->string('status')->default('confirmed'); // confirmed, checked_in, checked_out, cancelled
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'check_in', 'check_out']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('rooms');
    }
};

