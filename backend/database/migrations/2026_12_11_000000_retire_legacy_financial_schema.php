<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preflight every table before performing any schema operation.
        // Never silently discard historical financial records or active legacy requests.
        $tables = ['sandbox_settlement_reviews', 'doctor_earnings', 'consultation_payments', 'patient_payment_preferences'];
        foreach ($tables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException('Legacy financial records require authorized archival before retirement.');
            }
        }

        if (DB::table('consultations')->where('amount_minor', '!=', 0)
            ->orWhere('payment_status', '!=', 'not_required')
            ->orWhere('status', 'awaiting_payment')->exists()) {
            throw new RuntimeException('Legacy consultation billing state requires review before retirement.');
        }

        foreach ($tables as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('consultations', function (Blueprint $table) {
            $table->dropColumn(['amount_minor', 'payment_status']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Retired financial schema is not restored automatically. Restore a verified backup if rollback is required.');
    }
};
