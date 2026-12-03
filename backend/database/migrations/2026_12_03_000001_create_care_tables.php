<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('patient_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->text('birth_date');
            $table->text('phone');
            $table->timestamp('consented_at');
            $table->timestamps();
        });
        Schema::create('coverages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('payer');
            $table->text('member_number')->nullable();
            $table->string('verification_status')->default('unverified');
            $table->timestamps();
        });
        Schema::create('encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('coverage_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('service');
            $table->text('concern');
            $table->string('status')->default('queued')->index();
            $table->foreignId('csr_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('billing_status')->default('pending')->index();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('encounters');
        Schema::dropIfExists('coverages');
        Schema::dropIfExists('patient_profiles');
    }
};
