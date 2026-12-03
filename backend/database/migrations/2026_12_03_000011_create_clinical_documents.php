<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('clinical_documents',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->constrained()->restrictOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $t->uuid('request_key');$t->string('kind',20);
            $t->longText('payload');$t->text('issuer_snapshot');$t->text('patient_snapshot');
            $t->unsignedInteger('note_version');$t->timestamp('attested_at');$t->timestamps();
            $t->unique(['encounter_id','request_key']);$t->index(['encounter_id','kind']);
        });
        Schema::create('clinical_document_voids',function(Blueprint $t){
            $t->id();$t->foreignId('clinical_document_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $t->text('reason');$t->timestamp('attested_at');$t->timestamps();
        });
        Schema::create('clinical_note_amendments',function(Blueprint $t){
            $t->id();$t->foreignId('clinical_note_id')->constrained()->restrictOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->restrictOnDelete();$t->uuid('request_key');
            $t->string('field',40);$t->longText('correction');$t->text('reason');
            $t->unsignedInteger('original_version');$t->timestamp('attested_at');$t->timestamps();
            $t->unique(['clinical_note_id','request_key']);
        });
    }
    public function down():void{
        Schema::dropIfExists('clinical_note_amendments');Schema::dropIfExists('clinical_document_voids');Schema::dropIfExists('clinical_documents');
    }
};
