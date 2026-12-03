<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('identity_verifications', function(Blueprint $table){
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('coverage_id')->constrained()->restrictOnDelete();
            $table->string('status',30)->default('pending')->index();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reason',80)->nullable();
            $table->text('membership_reference')->nullable();
            $table->timestamp('acknowledged_at');
            $table->timestamps();
        });
        Schema::create('identity_evidence', function(Blueprint $table){
            $table->id();
            $table->foreignId('identity_verification_id')->unique()->constrained()->restrictOnDelete();
            $table->longText('card');
            $table->longText('selfie');
            $table->timestamps();
        });
        Schema::create('identity_audit_logs',function(Blueprint $table){
            $table->id();
            $table->foreignId('identity_verification_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action',40);
            $table->unsignedInteger('version');
            $table->timestamp('created_at');
            $table->index(['identity_verification_id','created_at']);
        });
    }
    public function down():void{
        Schema::dropIfExists('identity_audit_logs');
        Schema::dropIfExists('identity_evidence');
        Schema::dropIfExists('identity_verifications');
    }
};
