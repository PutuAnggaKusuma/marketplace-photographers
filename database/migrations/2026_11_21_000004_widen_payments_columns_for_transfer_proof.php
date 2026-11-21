<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('payments')) {
            DB::statement("ALTER TABLE `payments` MODIFY `bukti_transfer` VARCHAR(255) NULL");
            DB::statement("ALTER TABLE `payments` MODIFY `payment_link` VARCHAR(255) NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('payments')) {
            DB::statement("ALTER TABLE `payments` MODIFY `bukti_transfer` VARCHAR(100) NULL");
            DB::statement("ALTER TABLE `payments` MODIFY `payment_link` VARCHAR(100) NULL");
        }
    }
};
