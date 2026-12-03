<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::create('doctor_shifts',function(Blueprint $t){
            $t->id(); $t->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $t->dateTime('starts_at'); $t->dateTime('ends_at');
            $t->unsignedInteger('fee_centavos');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps(); $t->index(['doctor_id','starts_at','ends_at']);
        });
        Schema::create('doctor_availabilities',function(Blueprint $t){
            $t->foreignId('doctor_id')->primary()->constrained('users')->restrictOnDelete();
            $t->boolean('online')->default(false); $t->dateTime('heartbeat_at')->nullable();
            $t->dateTime('credential_reviewed_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::table('encounters',function(Blueprint $t){
            $t->foreignId('doctor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('doctor_shift_id')->nullable()->constrained()->restrictOnDelete();
            $t->dateTime('offer_expires_at')->nullable();
            $t->dateTime('connection_deadline')->nullable();
            $t->dateTime('accepted_at')->nullable();
            $t->unsignedInteger('doctor_fee_centavos')->nullable();
            $t->index(['doctor_id','status']);
        });
        Schema::create('dispatch_locks',function(Blueprint $t){$t->unsignedInteger('id')->primary();$t->unsignedBigInteger('revision')->default(0);});
        DB::table('dispatch_locks')->insert(['id'=>1,'revision'=>0]);
        // Existing out-of-scope roles and active legacy requests cannot enter the new dispatch flow.
        DB::table('users')->where('role','billing')->update(['account_status'=>'suspended']);
        DB::table('encounters')->whereIn('status',['queued','assigned'])->update(['status'=>'cancelled']);
    }
    public function down(): void {
        Schema::dropIfExists('dispatch_locks');
        Schema::table('encounters',function(Blueprint $t){
            $t->dropIndex(['doctor_id','status']);
            $t->dropConstrainedForeignId('doctor_shift_id');$t->dropConstrainedForeignId('doctor_id');
            $t->dropColumn(['offer_expires_at','connection_deadline','accepted_at','doctor_fee_centavos']);
        });
        Schema::dropIfExists('doctor_availabilities');Schema::dropIfExists('doctor_shifts');
    }
};
