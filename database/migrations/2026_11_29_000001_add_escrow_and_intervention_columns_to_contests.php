<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photo_contests', function (Blueprint $table) {
            if (!Schema::hasColumn('photo_contests', 'payout_status')) {
                $table->string('payout_status', 30)->default('none')->after('bank_account_holder');
            }
            if (!Schema::hasColumn('photo_contests', 'platform_fee_amount')) {
                $table->decimal('platform_fee_amount', 12, 2)->default(0)->after('payout_status');
            }
            if (!Schema::hasColumn('photo_contests', 'payout_amount')) {
                $table->decimal('payout_amount', 12, 2)->default(0)->after('platform_fee_amount');
            }
            if (!Schema::hasColumn('photo_contests', 'payout_proof_url')) {
                $table->string('payout_proof_url', 255)->nullable()->after('payout_amount');
            }
            if (!Schema::hasColumn('photo_contests', 'payout_note')) {
                $table->text('payout_note')->nullable()->after('payout_proof_url');
            }
            if (!Schema::hasColumn('photo_contests', 'payout_at')) {
                $table->timestamp('payout_at')->nullable()->after('payout_note');
            }
            if (!Schema::hasColumn('photo_contests', 'admin_intervention_note')) {
                $table->text('admin_intervention_note')->nullable()->after('catatan_admin');
            }
        });

        Schema::table('contest_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('contest_submissions', 'disqualification_reason')) {
                $table->text('disqualification_reason')->nullable()->after('catatan_juri');
            }
        });
    }

    public function down(): void
    {
        Schema::table('photo_contests', function (Blueprint $table) {
            $cols = array_filter([
                'payout_status',
                'platform_fee_amount',
                'payout_amount',
                'payout_proof_url',
                'payout_note',
                'payout_at',
                'admin_intervention_note',
            ], fn ($col) => Schema::hasColumn('photo_contests', $col));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('contest_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('contest_submissions', 'disqualification_reason')) {
                $table->dropColumn('disqualification_reason');
            }
        });
    }
};
