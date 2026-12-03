<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::table('users',fn(Blueprint $t)=>$t->unsignedInteger('security_epoch')->default(1));
        Schema::create('security_events',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('action',60);$t->timestamp('created_at');$t->index(['user_id','created_at']);
        });
    }
    public function down():void{Schema::dropIfExists('security_events');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('security_epoch'));}
};
