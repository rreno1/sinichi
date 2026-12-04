<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->string('provider_reference', 100)->unique();
            $table->string('state', 24);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamps();
            $table->index(['patient_id', 'state', 'ends_at']);
        });
        Schema::create('in_house_doctors', function (Blueprint $table) {
            $table->foreignId('doctor_id')->primary()->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
        Schema::create('appointment_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('state', 24)->default('open');
            $table->timestamps();
            $table->index(['doctor_id', 'state', 'starts_at']);
        });
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->foreignId('slot_id')->constrained('appointment_slots')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('membership_id')->constrained('premium_memberships')->restrictOnDelete();
            $table->string('state', 24);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['slot_id', 'state']);
            $table->index(['patient_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('appointment_slots');
        Schema::dropIfExists('in_house_doctors');
        Schema::dropIfExists('premium_memberships');
    }
};
