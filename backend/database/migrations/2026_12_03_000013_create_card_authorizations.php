<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('demo_card_authorizations',function(Blueprint $t){
            $t->id();$t->foreignId('consultation_invoice_id')->unique()->constrained()->restrictOnDelete();
            $t->uuid('reference')->unique();$t->string('network',20);
            $t->unsignedInteger('amount_centavos');$t->string('status',20)->default('authorized');
            $t->timestamp('authorized_at');$t->timestamp('expires_at');$t->timestamp('captured_at')->nullable();
            $t->timestamp('released_at')->nullable();$t->string('release_reason',50)->nullable();$t->timestamps();
            $t->index(['status','expires_at']);
        });
    }
    public function down():void{Schema::dropIfExists('demo_card_authorizations');}
};
