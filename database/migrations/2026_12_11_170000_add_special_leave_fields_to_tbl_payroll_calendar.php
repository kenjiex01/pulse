<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('tbl_payroll_calendar', 'leave_days')) {
            return;
        }

        Schema::table('tbl_payroll_calendar', function (Blueprint $table) {
            $table->decimal('leave_days', 8, 2)->nullable()->after('is_allowance_period');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('tbl_payroll_calendar', 'leave_days')) {
            return;
        }

        Schema::table('tbl_payroll_calendar', function (Blueprint $table) {
            $table->dropColumn('leave_days');
        });
    }
};
