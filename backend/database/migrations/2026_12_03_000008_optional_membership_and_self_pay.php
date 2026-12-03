<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_verifications',fn(Blueprint $t)=>$t->dropForeign(['coverage_id']));
        Schema::table('identity_verifications',function(Blueprint $t){
            $t->unsignedBigInteger('coverage_id')->nullable()->change();
            $t->string('id_type',30)->default('philhealth');
        });
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_verifications',fn(Blueprint $t)=>$t->foreign('coverage_id')->references('id')->on('coverages')->restrictOnDelete());
        Schema::create('self_pay_rates',function(Blueprint $t){
            $t->id();$t->unsignedInteger('amount_centavos');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->timestamps();
        });
        Schema::table('encounters',function(Blueprint $t){
            $t->foreignId('self_pay_rate_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedInteger('self_pay_centavos')->nullable();
            $t->timestamp('price_accepted_at')->nullable();
        });
        Schema::create('membership_reviews',function(Blueprint $t){
            $t->id();$t->foreignId('coverage_id')->constrained()->restrictOnDelete();
            $t->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $t->text('reference');$t->timestamps();
        });
    }
    public function down():void{
        // Rollback must not silently erase valid identity-only submissions.
        if(\Illuminate\Support\Facades\DB::table('identity_verifications')->whereNull('coverage_id')->exists())throw new \RuntimeException('Identity-only records exist; rollback requires an explicit data migration.');
        Schema::dropIfExists('membership_reviews');
        Schema::table('encounters',function(Blueprint $t){$t->dropConstrainedForeignId('self_pay_rate_id');$t->dropColumn(['self_pay_centavos','price_accepted_at']);});
        Schema::dropIfExists('self_pay_rates');
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_verifications',fn(Blueprint $t)=>$t->dropForeign(['coverage_id']));
        Schema::table('identity_verifications',function(Blueprint $t){$t->unsignedBigInteger('coverage_id')->nullable(false)->change();$t->dropColumn('id_type');});
        if (Schema::getConnection()->getDriverName() === 'mysql') Schema::table('identity_verifications',fn(Blueprint $t)=>$t->foreign('coverage_id')->references('id')->on('coverages')->restrictOnDelete());
    }
};
