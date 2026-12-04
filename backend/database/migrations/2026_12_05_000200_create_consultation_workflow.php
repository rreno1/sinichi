<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultation_dispatch_lock', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
        });
        DB::table('consultation_dispatch_lock')->insert(['id' => 1]);

        Schema::create('doctor_presence', function (Blueprint $table) {
            $table->foreignId('doctor_id')->primary()->constrained('users')->restrictOnDelete();
            $table->boolean('wants_consulting')->default(false);
            $table->timestamp('heartbeat_at')->nullable();
        });

        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('profile_version_id')->constrained('patient_profile_versions')->restrictOnDelete();
            $table->string('status', 32)->index();
            $table->text('encrypted_concern');
            $table->timestamp('requested_at');
            $table->timestamp('matched_at')->nullable();
            $table->timestamp('patient_joined_at')->nullable();
            $table->timestamp('doctor_joined_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('amount_minor')->default(0);
            $table->string('payment_status', 32)->default('not_required');
            $table->timestamps();
            $table->index(['status', 'requested_at', 'id']);
            $table->index(['patient_id', 'status']);
            $table->index(['doctor_id', 'status']);
        });

        Schema::create('consultation_declines', function (Blueprint $table) {
            $table->foreignId('consultation_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->primary(['consultation_id', 'doctor_id']);
        });

        Schema::create('consultation_notes', function (Blueprint $table) {
            $table->foreignId('consultation_id')->primary()->constrained()->restrictOnDelete();
            $table->text('encrypted_payload');
            $table->unsignedInteger('revision')->default(1);
            $table->timestamp('updated_at');
        });

        Schema::create('consultation_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->restrictOnDelete();
            $table->string('kind', 40);
            $table->text('encrypted_payload');
            $table->timestamp('created_at');
        });

        Schema::create('consultation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('event', 40);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['consultation_events', 'consultation_documents', 'consultation_notes', 'consultation_declines', 'consultations', 'doctor_presence', 'consultation_dispatch_lock'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
