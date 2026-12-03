<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration{
    public function up():void{
        Schema::table('users',function(Blueprint $t){$t->text('mfa_secret')->nullable();$t->timestamp('mfa_enabled_at')->nullable();$t->unsignedBigInteger('mfa_last_step')->nullable();});
        Schema::create('email_verification_challenges',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $t->string('token_hash',64);$t->timestamp('expires_at');$t->timestamps();
        });
    }
    public function down():void{
        Schema::dropIfExists('email_verification_challenges');
        Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['mfa_secret','mfa_enabled_at','mfa_last_step']));
    }
};
