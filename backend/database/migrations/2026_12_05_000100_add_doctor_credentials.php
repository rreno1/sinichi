<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctor_applications', function (Blueprint $table) {
            $table->text('professional_profile')->nullable();
            $table->char('license_digest', 64)->nullable()->unique();
            $table->date('license_expires_on')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('onboarded_at')->nullable();
        });

        Schema::create('doctor_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('doctor_applications', 'user_id')->restrictOnDelete();
            $table->string('kind', 40);
            $table->mediumText('encrypted_contents');
            $table->unsignedInteger('size');
            $table->timestamps();
            $table->unique(['user_id', 'kind']);
        });

        Schema::create('doctor_application_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('doctor_applications', 'user_id')->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32);
            $table->boolean('license_checked')->default(false);
            $table->boolean('identity_checked')->default(false);
            $table->boolean('documents_checked')->default(false);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_application_decisions');
        Schema::dropIfExists('doctor_credentials');
        Schema::table('doctor_applications', function (Blueprint $table) {
            $table->dropUnique(['license_digest']);
            $table->dropColumn(['professional_profile', 'license_digest', 'license_expires_on', 'submitted_at', 'onboarded_at']);
        });
    }
};
