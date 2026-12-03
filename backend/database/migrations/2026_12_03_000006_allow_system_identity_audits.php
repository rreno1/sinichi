<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->unsignedBigInteger('actor_id')->nullable()->change());
    }
    public function down():void{
        \Illuminate\Support\Facades\DB::table('identity_audit_logs')->whereNull('actor_id')->delete();
        Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->unsignedBigInteger('actor_id')->nullable(false)->change());
    }
};
