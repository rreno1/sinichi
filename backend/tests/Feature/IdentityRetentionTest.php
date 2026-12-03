<?php
use App\Models\{IdentityVerification,User,Coverage};
use App\Services\IdentityRetentionService;
use Illuminate\Support\Facades\DB;
it('purges abandoned pending evidence and records a system audit',function(){
    $patient=User::factory()->onboarded()->create();
    $coverage=Coverage::factory()->create(['user_id'=>$patient->id]);
    $v=IdentityVerification::factory()->create(['user_id'=>$patient->id,'coverage_id'=>$coverage->id]);
    $v->evidence()->create(['card'=>base64_encode('synthetic card'),'selfie'=>base64_encode('synthetic selfie')]);
    $this->travel(8)->days();
    app(IdentityRetentionService::class)->purgeExpired();
    expect($v->fresh()->status)->toBe('resubmit');
    expect($v->evidence()->exists())->toBeFalse();
    expect(DB::table('identity_audit_logs')->where('action','evidence_expired')->whereNull('actor_id')->count())->toBe(1);
});
