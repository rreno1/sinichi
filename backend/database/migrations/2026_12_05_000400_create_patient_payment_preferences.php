<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_payment_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            $table->string('state', 32)->default('not_started');
            $table->uuid('reference')->nullable()->unique();
            $table->string('session_id', 80)->nullable()->unique();
            $table->text('encrypted_checkout')->nullable();
            $table->string('customer_id', 80)->nullable();
            $table->text('encrypted_token')->nullable();
            $table->char('token_digest', 64)->nullable()->unique();
            $table->string('network', 16)->nullable();
            $table->char('last_four', 4)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_payment_preferences');
    }
};
