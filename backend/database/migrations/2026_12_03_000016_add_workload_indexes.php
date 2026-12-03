<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const INDEXES = [
        'encounters'=>[
            'enc_dispatch_deadline'=>['status','connection_deadline'],
            'enc_dispatch_offer'=>['status','offer_expires_at'],
            'enc_dispatch_fifo'=>['status','service','created_at','id'],
            'enc_patient_history'=>['user_id','service','created_at','id'],
            'enc_patient_active'=>['user_id','status'],
        ],
        'doctor_shifts'=>['shift_start_end'=>['starts_at','ends_at']],
        'identity_verifications'=>['identity_retention'=>['status','updated_at']],
    ];
    public function up():void{
        foreach(self::INDEXES as $table=>$indexes)Schema::table($table,function(Blueprint $t)use($indexes){
            foreach($indexes as $name=>$columns)$t->index($columns,$name);
        });
    }
    public function down():void{
        foreach(self::INDEXES as $table=>$indexes)Schema::table($table,function(Blueprint $t)use($indexes){
            foreach($indexes as $name=>$columns)$t->dropIndex($name);
        });
    }
};
