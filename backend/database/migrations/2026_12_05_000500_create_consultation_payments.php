<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_payments', function (Blueprint $table) {
            $table->foreignId('consultation_id')->primary()->constrained()->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->unsignedInteger('amount_minor');
            $table->char('currency', 3)->default('PHP');
            $table->string('state', 32)->index();
            $table->string('customer_id', 80)->nullable();
            $table->string('payment_request_id', 80)->nullable()->unique();
            $table->string('payment_id', 80)->nullable()->unique();
            $table->string('session_id', 80)->nullable()->unique();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('capture_requested_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('release_requested_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_payments');
    }
};
