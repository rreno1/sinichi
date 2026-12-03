<?php
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

it('sends reset notifications only to active accounts and returns generic responses',function(){
    Notification::fake();
    $user=User::factory()->create();
    $invited=User::factory()->csr()->create(['account_status'=>'invited']);
    $this->withHeader('Referer','http://localhost:5173/')->postJson('/api/forgot-password',['email'=>$user->email])->assertOk();
    $this->postJson('/api/forgot-password',['email'=>$invited->email])->assertOk();
    $this->postJson('/api/forgot-password',['email'=>'missing@sinichi.test'])->assertOk();
    Notification::assertSentTo($user,ResetPassword::class);
    Notification::assertNotSentTo($invited,ResetPassword::class);
});
it('resets passwords with a valid single-use broker token',function(){
    $user=User::factory()->create();
    $token=Password::createToken($user);
    $data=['email'=>$user->email,'token'=>$token,'password'=>'New-Synthetic-Password-123','password_confirmation'=>'New-Synthetic-Password-123'];
    $this->withHeader('Referer','http://localhost:5173/')->postJson('/api/reset-password',$data)->assertOk();
    expect(Hash::check($data['password'],$user->fresh()->password))->toBeTrue();
    $this->postJson('/api/reset-password',$data)->assertUnprocessable();
});
it('changes passwords only after current password verification',function(){
    $user=User::factory()->create(['password'=>'Old-Synthetic-Password-123']);
    $data=['current_password'=>'wrong','password'=>'New-Synthetic-Password-123','password_confirmation'=>'New-Synthetic-Password-123'];
    $this->actingAs($user)->withHeader('Referer','http://localhost:5173/')->putJson('/api/password',$data)->assertUnprocessable();
    $this->putJson('/api/password',array_replace($data,['current_password'=>'Old-Synthetic-Password-123']))->assertOk();
    expect(Hash::check($data['password'],$user->fresh()->password))->toBeTrue();
});
