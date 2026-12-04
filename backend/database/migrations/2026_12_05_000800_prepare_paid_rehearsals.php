<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultation_payments', function (Blueprint $table) {
            $table->text('encrypted_checkout')->nullable();
            $table->unsignedInteger('doctor_fee_minor')->nullable();
            $table->timestamp('last_checked_at')->nullable();
        });
        Schema::create('doctor_earnings', function (Blueprint $table) {
            $table->foreignId('consultation_id')->primary()->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('state', 32);
            $table->timestamp('created_at');
            $table->index(['doctor_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_earnings');
        Schema::table('consultation_payments', function (Blueprint $table) {
            $table->dropColumn(['encrypted_checkout', 'doctor_fee_minor', 'last_checked_at']);
        });
    }
};
