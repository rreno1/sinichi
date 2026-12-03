<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('consultation_invoices',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->unique()->constrained()->restrictOnDelete();
            $t->string('basis',20);$t->unsignedInteger('amount_centavos');$t->char('currency',3)->default('PHP');
            $t->foreignId('self_pay_rate_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('billing_rule_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedInteger('draft_version')->nullable();$t->timestamp('finalized_at');
            $t->foreignId('finalized_by')->constrained('users')->restrictOnDelete();$t->timestamps();
        });
        Schema::create('demo_payments',function(Blueprint $t){
            $t->id();$t->foreignId('consultation_invoice_id')->unique()->constrained()->restrictOnDelete();
            $t->uuid('reference')->unique();$t->unsignedInteger('amount_centavos');$t->timestamp('accepted_at');$t->timestamp('simulated_at');$t->timestamps();
        });
        Schema::create('demo_refunds',function(Blueprint $t){
            $t->id();$t->foreignId('demo_payment_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('amount_centavos');$t->text('reason');$t->timestamp('simulated_at');$t->timestamps();
        });
        Schema::create('doctor_earnings',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('doctor_shift_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('amount_centavos');$t->timestamp('earned_at');$t->timestamps();$t->index(['doctor_id','earned_at']);
        });
        Schema::create('demo_payouts',function(Blueprint $t){
            $t->id();$t->foreignId('doctor_earning_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('amount_centavos');$t->uuid('reference')->unique();$t->timestamp('simulated_at');$t->timestamps();
        });
    }
    public function down():void{
        foreach(['demo_payouts','doctor_earnings','demo_refunds','demo_payments','consultation_invoices'] as $table)Schema::dropIfExists($table);
    }
};
