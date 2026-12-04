<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sandbox_settlement_reviews', function (Blueprint $table) {
            $table->foreignId('consultation_id')->primary()->constrained('doctor_earnings', 'consultation_id')->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('statement_reference', 100);
            $table->unsignedInteger('observed_minor');
            $table->timestamp('reviewed_at');
        });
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

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropColumn(['coverage_discount_minor', 'coverage_status']);
        });
        Schema::dropIfExists('patient_coverage_preferences');
        Schema::dropIfExists('sandbox_settlement_reviews');
    }
};
