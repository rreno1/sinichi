<?php
use App\Models\User;
use Illuminate\Support\Facades\{DB,Notification};
use OTPHP\TOTP;
it('blocks unverified accounts and consumes account-bound email verification codes once',function(){
    $u=User::factory()->unverified()->create();$token=bin2hex(random_bytes(32));
    $this->withHeader('Referer','http://localhost:5173/')->actingAs($u)->getJson('/api/profile')->assertForbidden()->assertHeader('Cache-Control','no-store, private');
    DB::table('email_verification_challenges')->insert(['user_id'=>$u->id,'token_hash'=>hash('sha256',$token),'expires_at'=>now()->addMinutes(15),'created_at'=>now(),'updated_at'=>now()]);
    $this->postJson('/api/security/email/verify',['code'=>$token])->assertOk()->assertJsonPath('user.email_verified',true);
    $this->postJson('/api/security/email/verify',['code'=>$token])->assertUnprocessable();
});
it('rejects revoked browser sessions and protects error responses',function(){
    $u=User::factory()->create();$this->withHeader('Referer','http://localhost:5173/')->actingAs($u)
        ->withSession(['security_user'=>$u->id,'security_epoch'=>0,'security_started'=>now()->timestamp])->getJson('/api/me')->assertUnauthorized()->assertHeader('X-Content-Type-Options','nosniff');
});
it('requires staff authenticator enrollment and rejects replayed codes',function(){
    $u=User::factory()->admin()->onboarded()->create();
    $this->withHeader('Referer','http://localhost:5173/')->withCredentials();
    $login=$this->postJson('/api/login',['email'=>$u->email,'password'=>'password'])->assertOk();
    $cookie=config('session.cookie');
    $this->withCookie($cookie,$login->getCookie($cookie)->getValue());
    auth()->forgetGuards();
    $this->getJson('/api/admin/staff')->assertForbidden();
    $r=$this->postJson('/api/security/mfa/enroll',['password'=>'password'])->assertOk();
    $otp=TOTP::createFromSecret($r->json('secret'));$code=$otp->at(now()->timestamp);
    $verified=$this->postJson('/api/security/mfa/challenge',['code'=>$code])->assertOk()->assertJsonPath('mfa_satisfied',true);
    $this->withCookie($cookie,$verified->getCookie($cookie)->getValue());
    auth()->forgetGuards();
    $this->getJson('/api/admin/staff')->assertOk();
    $this->postJson('/api/security/mfa/challenge',['code'=>$code])->assertUnprocessable();
    expect($u->fresh()->mfa_enabled_at)->not->toBeNull();
});
it('rejects oversized bcrypt passwords rather than silently truncating them',function(){
    $pw=str_repeat('a',73);
    $this->withHeader('Referer','http://localhost:5173/')->postJson('/api/register',['name'=>'Synthetic','email'=>'oversize@sinichi.test','password'=>$pw,'password_confirmation'=>$pw])->assertUnprocessable();
});

it('rejects oversized requests before reaching controllers',function(){
    $this->actingAs(User::factory()->create())->postJson('/api/coverage',['padding'=>str_repeat('x',300000)])->assertStatus(413)->assertHeader('X-Content-Type-Options','nosniff');
});

it('rejects oversized non-JSON request bodies',function(){
    $this->actingAs(User::factory()->create())->call('POST','/api/coverage',[],[],[],['CONTENT_TYPE'=>'text/plain','HTTP_ACCEPT'=>'application/json'],str_repeat('x',300000))->assertStatus(413);
});

it('fails closed if the dispatch lock row is absent',function(){
    DB::table('dispatch_locks')->where('id',1)->delete();
    expect(fn()=>app(\App\Services\DispatchService::class)->transaction(fn()=>true))->toThrow(\RuntimeException::class,'Dispatch lock unavailable.');
});
it('blocks prototype APIs in production',function(){
    $this->app->instance('env','production');
    try{$this->getJson('/api/me')->assertStatus(503)->assertHeader('Cache-Control','no-store, private');}
    finally{$this->app->instance('env','testing');}
});
