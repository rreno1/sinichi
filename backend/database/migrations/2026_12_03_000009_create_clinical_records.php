<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('patient_health_profiles',function(Blueprint $t){
            $t->id();$t->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            foreach(['allergies','conditions','medications','history'] as $field)$t->text($field)->nullable();
            $t->unsignedInteger('version')->default(1);$t->timestamps();
        });
        Schema::create('consultation_consents',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('notice_version',40);$t->timestamp('accepted_at');$t->timestamps();
        });
        Schema::create('clinical_notes',function(Blueprint $t){
            $t->id();$t->foreignId('encounter_id')->unique()->constrained()->restrictOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            foreach(['subjective','objective','assessment','plan','provider_location','companions','remote_limitations','patient_summary'] as $field)$t->text($field)->nullable();
            $t->string('status',20)->default('draft');$t->unsignedInteger('version')->default(1);
            $t->timestamp('attested_at')->nullable();$t->timestamps();
        });
        Schema::create('clinical_access_logs',function(Blueprint $t){
            $t->id();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('encounter_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('action',50);$t->unsignedInteger('version')->nullable();$t->timestamp('created_at');
            $t->index(['patient_id','created_at']);$t->index(['encounter_id','created_at']);
        });
    }
    public function down():void{
        Schema::dropIfExists('clinical_access_logs');Schema::dropIfExists('clinical_notes');Schema::dropIfExists('consultation_consents');Schema::dropIfExists('patient_health_profiles');
    }
};
