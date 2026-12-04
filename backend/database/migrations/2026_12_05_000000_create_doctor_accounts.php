<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_invitations', function (Blueprint $table) {
            $table->char('digest', 64)->primary();
            $table->string('email')->index();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('created_at');
        });

        Schema::table('pending_patient_registrations', function (Blueprint $table) {
            $table->char('doctor_invitation_digest', 64)->nullable();
        });

        Schema::create('doctor_applications', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            $table->string('status', 32)->default('credentials_required');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_applications');
        Schema::table('pending_patient_registrations', function (Blueprint $table) {
            $table->dropColumn('doctor_invitation_digest');
        });
        Schema::dropIfExists('doctor_invitations');
    }
};
