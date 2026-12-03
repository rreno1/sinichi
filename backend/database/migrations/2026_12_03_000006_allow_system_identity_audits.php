<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->dropForeign(['actor_id']));
        Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->unsignedBigInteger('actor_id')->nullable()->change());
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->foreign('actor_id')->references('id')->on('users')->restrictOnDelete());
    }
    public function down():void{
        \Illuminate\Support\Facades\DB::table('identity_audit_logs')->whereNull('actor_id')->delete();
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->dropForeign(['actor_id']));
        Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->unsignedBigInteger('actor_id')->nullable(false)->change());
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_audit_logs',fn(Blueprint $t)=>$t->foreign('actor_id')->references('id')->on('users')->restrictOnDelete());
    }
};
