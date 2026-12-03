<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('patient_profiles', function (Blueprint $table) {
            $table->text('address')->nullable();
        });
        Schema::create('dependents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('name');
            $table->text('birth_date');
            $table->string('relationship', 40);
            $table->timestamp('authority_declared_at');
            $table->timestamps();
        });
        Schema::table('coverages', function (Blueprint $table) {
            $table->string('provider_name', 150)->nullable();
            $table->text('plan_name')->nullable();
            $table->date('expires_on')->nullable();
            $table->index(['user_id','payer']);
        });
        Schema::table('encounters', function (Blueprint $table) {
            $table->foreignId('dependent_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('current_location')->nullable();
        });
        Schema::create('assistance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $table->string('program', 40);
            $table->string('status', 40)->default('pending_review')->index();
            $table->timestamps();
            $table->unique(['encounter_id','program']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('assistance_requests');
        Schema::table('encounters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dependent_id');
            $table->dropColumn('current_location');
        });
        Schema::table('coverages', function (Blueprint $table) {
            $table->dropIndex(['user_id','payer']);
            $table->dropColumn(['provider_name','plan_name','expires_on']);
        });
        Schema::dropIfExists('dependents');
        Schema::table('patient_profiles', fn (Blueprint $table) => $table->dropColumn('address'));
    }
};
