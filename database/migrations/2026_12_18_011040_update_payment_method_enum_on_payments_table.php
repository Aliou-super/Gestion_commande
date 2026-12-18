<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE payments MODIFY method ENUM('cash','card','transfer','mobile_money','orange_money','mtn_momo','wave','moov_money','check') NOT NULL DEFAULT 'cash'");
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("UPDATE payments SET method = 'mobile_money' WHERE method IN ('orange_money','mtn_momo','wave','moov_money')");
        DB::statement("ALTER TABLE payments MODIFY method ENUM('cash','card','transfer','mobile_money','check') NOT NULL DEFAULT 'cash'");
    }
};
