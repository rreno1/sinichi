<?php
use App\Models\{User,Coverage,IdentityVerification};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
function identityPatient():User{
    $patient=User::factory()->onboarded()->create();
    Coverage::factory()->create(['user_id'=>$patient->id]);
    return $patient;
}
function identityPhoto(string $name,int $rgb):UploadedFile{
    $image=imagecreatetruecolor(640,480);imagefill($image,0,0,$rgb);
    ob_start();imagejpeg($image);$bytes=ob_get_clean();
    return UploadedFile::fake()->createWithContent($name,$bytes);
}
function reviewSession(User $admin):array{return ['identity_review_user'=>$admin->id,'identity_review_until'=>now()->addMinutes(5)->timestamp];}
it('requires verified identity before dispatch and denies staff access to identity evidence',function(){
    $patient=identityPatient();
    $this->actingAs($patient)->getJson('/api/capacity')->assertForbidden();
    $this->postJson('/api/encounters',[])->assertForbidden();
    $this->actingAs(User::factory()->csr()->onboarded()->create())->getJson('/api/admin/identity')->assertForbidden();
});
it('encrypts normalized evidence and enforces recent admin confirmation and audited decisions',function(){
    $patient=identityPatient();
    $this->actingAs($patient)->postJson('/api/identity',['card'=>identityPhoto('card.jpg',0x334455),'selfie'=>identityPhoto('selfie.jpg',0x112233),'acknowledgment'=>true])->assertCreated()->assertJsonPath('verification.status','pending');
    $v=IdentityVerification::firstOrFail();
    $raw=DB::table('identity_evidence')->first();
    expect($raw->card)->not->toBe($v->evidence->card);
    $this->putJson('/api/coverage/'.$v->coverage_id,['payer'=>'philhealth','member_number'=>'Changed'])->assertConflict();
    $this->postJson('/api/identity',['card'=>identityPhoto('card.jpg',0x334455),'selfie'=>identityPhoto('selfie.jpg',0x112233),'acknowledgment'=>true])->assertConflict();
    $admin=User::factory()->admin()->onboarded()->create();
    $this->actingAs($admin)->getJson('/api/admin/identity/'.$v->id)->assertForbidden();
    $this->withHeader('Referer','http://localhost:5173/')->withSession(reviewSession($admin))->getJson('/api/admin/identity/'.$v->id)->assertOk();
    $this->get('/api/admin/identity/'.$v->id.'/image/card')->assertOk()->assertHeader('Content-Type','image/jpeg');
    $data=['version'=>1,'decision'=>'approved','identity_confirmed'=>true,'membership_confirmed'=>true,'membership_reference'=>'SYNTHETIC-REFERENCE'];
    $this->postJson('/api/admin/identity/'.$v->id.'/decision',array_replace($data,['version'=>2]))->assertConflict();
    $this->postJson('/api/admin/identity/'.$v->id.'/decision',array_replace($data,['membership_confirmed'=>false]))->assertUnprocessable();
    $this->postJson('/api/admin/identity/'.$v->id.'/decision',$data)->assertOk();
    expect($patient->fresh()->verifiedPhilHealth())->toBeTrue();
    expect(DB::table('identity_evidence')->count())->toBe(0);
    expect(DB::table('identity_audit_logs')->where('action','card_viewed')->count())->toBe(1);
    $this->get('/api/admin/identity/'.$v->id.'/image/card')->assertNotFound();
});
it('rejects invalid or duplicate photos',function(){
    $this->actingAs(identityPatient())->postJson('/api/identity',['card'=>UploadedFile::fake()->createWithContent('card.jpg','not an image'),'selfie'=>identityPhoto('selfie.jpg',1),'acknowledgment'=>true])->assertUnprocessable();
    $this->postJson('/api/identity',['card'=>identityPhoto('card.jpg',2),'selfie'=>identityPhoto('selfie.jpg',2),'acknowledgment'=>true])->assertUnprocessable();
    expect(IdentityVerification::count())->toBe(0);
});
