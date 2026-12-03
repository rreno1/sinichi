<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('video_rooms',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->unique()->constrained()->restrictOnDelete();
            $t->string('state',20)->default('waiting');$t->unsignedInteger('generation')->default(1);
            foreach(['patient','doctor'] as $role){
                $t->string($role.'_lease',64)->nullable();
                $t->timestamp($role.'_heartbeat')->nullable();
                $t->boolean($role.'_connected')->default(false);
            }
            $t->longText('offer')->nullable();$t->longText('answer')->nullable();
            $t->timestamp('connected_at')->nullable();$t->timestamp('ended_at')->nullable();
            $t->string('end_reason',30)->nullable();$t->timestamp('expires_at');
            $t->timestamps();$t->index(['state','expires_at']);
        });
    }
    public function down():void{Schema::dropIfExists('video_rooms');}
};
