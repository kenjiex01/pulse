<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tbl_employees')) {
            return;
        }

        Schema::table('tbl_employees', function (Blueprint $table) {
            $table->string('phone', 64)->nullable()->change();
            $table->string('home_phone', 64)->nullable()->change();
            $table->string('work_phone', 64)->nullable()->change();
            $table->string('emergency_contact_phone', 64)->nullable()->change();
            $table->string('fax_number', 64)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tbl_employees')) {
            return;
        }

        Schema::table('tbl_employees', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->change();
            $table->string('home_phone', 30)->nullable()->change();
            $table->string('work_phone', 30)->nullable()->change();
            $table->string('emergency_contact_phone', 30)->nullable()->change();
            $table->string('fax_number', 30)->nullable()->change();
        });
    }
};
