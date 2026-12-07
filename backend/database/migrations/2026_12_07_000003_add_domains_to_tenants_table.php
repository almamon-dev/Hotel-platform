<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('subdomain', 63)->nullable()->after('slug');
            $table->string('custom_domain')->nullable()->after('subdomain');
        });

        // Backfill existing tenants so subdomain is always populated
        DB::table('tenants')->whereNull('subdomain')->update([
            'subdomain' => DB::raw('slug'),
        ]);

        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('subdomain', 63)->nullable(false)->unique()->change();
            $table->unique('custom_domain');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropUnique(['subdomain']);
            $table->dropUnique(['custom_domain']);
            $table->dropColumn(['subdomain', 'custom_domain']);
        });
    }
};

