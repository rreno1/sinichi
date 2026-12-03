<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('billing_rules',function(Blueprint $t){
            $t->id();$t->string('clinic_code',80);$t->string('clinic_name',150);$t->string('provider_type',20);
            $t->date('effective_from');$t->date('review_due_on');
            $t->unsignedInteger('approved_copay_centavos');$t->unsignedInteger('annual_cap_centavos');
            $t->string('source_url',500);$t->string('issuance',150);$t->text('partner_reference');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->timestamps();
            $t->unique(['clinic_code','effective_from']);
        });
        Schema::create('billing_drafts',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('billing_rule_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $t->string('eligibility',20);$t->text('eligibility_reference');
            $t->date('benefit_date');$t->unsignedInteger('prior_copay_centavos')->nullable();
            $t->unsignedInteger('estimated_charge_centavos')->nullable();
            $t->unsignedInteger('version')->default(1);$t->timestamps();
        });
        Schema::create('billing_audit_logs',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action',40);$t->unsignedInteger('version')->nullable();
            $t->json('snapshot')->nullable();$t->timestamp('created_at');
            $t->index(['encounter_id','created_at']);
        });
    }
    public function down():void{
        Schema::dropIfExists('billing_audit_logs');Schema::dropIfExists('billing_drafts');Schema::dropIfExists('billing_rules');
    }
};
