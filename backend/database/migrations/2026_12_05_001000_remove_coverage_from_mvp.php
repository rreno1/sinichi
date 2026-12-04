<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The retired feature never authorized a deduction. Do not silently
        // erase a financial adjustment if an operator changed the data.
        if (DB::table('consultations')->where('coverage_discount_minor', '!=', 0)
            ->orWhere('coverage_status', '!=', 'not_applied')->exists()) {
            throw new RuntimeException('Unexpected legacy coverage adjustment; review before migrating.');
        }

        Schema::dropIfExists('patient_coverage_preferences');
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropColumn(['coverage_discount_minor', 'coverage_status']);
        });
    }

    public function down(): void
    {
        // Schema rollback does not recover discarded test preferences.
        Schema::create('patient_coverage_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            $table->boolean('interested')->default(false);
            $table->timestamps();
        });
        Schema::table('consultations', function (Blueprint $table) {
            $table->unsignedInteger('coverage_discount_minor')->default(0);
            $table->string('coverage_status', 24)->default('not_applied');
        });
    }
};
