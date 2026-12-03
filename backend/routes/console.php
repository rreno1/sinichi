<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sinichi:create-admin',function(){
    if(\App\Models\User::withTrashed()->where('role','admin')->exists()){
        $this->error('An administrator already exists. Use the controlled account recovery process.');
        return 1;
    }
    $name=$this->ask('Administrator full name');
    $email=strtolower(trim((string)$this->ask('Administrator email')));
    $password=$this->secret('Password (at least 12 characters)');
    $confirmation=$this->secret('Confirm password');
    $data=\Illuminate\Support\Facades\Validator::make(['name'=>$name,'email'=>$email,'password'=>$password,'password_confirmation'=>$confirmation],['name'=>'required|string|max:150','email'=>'required|email|max:254|unique:users,email','password'=>['required','confirmed','max:255',\Illuminate\Validation\Rules\Password::min(12),new \App\Rules\PasswordByteLimit]])->validate();
    $user=new \App\Models\User(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);
    $user->role='admin';
    $user->account_status='active';
    $user->save();
    $this->info('Administrator created. Sign in and complete onboarding.');
    return 0;
})->purpose('Provision the initial administrator through a trusted console');

\Illuminate\Support\Facades\Schedule::call(fn()=>app(\App\Services\DispatchService::class)->tick())->name('sinichi-dispatch')->everyTenSeconds()->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::call(fn()=>app(\App\Services\IdentityRetentionService::class)->purgeExpired())->name('sinichi-identity-retention')->hourly()->withoutOverlapping();

Artisan::command('sinichi:reset-staff-authenticator {email}',function(){
    $email=strtolower(trim((string)$this->argument('email')));
    if(!$this->confirm('Confirm identity through the documented offline recovery procedure before resetting the authenticator. Continue?'))return 1;
    \Illuminate\Support\Facades\DB::transaction(function()use($email){
        $u=\App\Models\User::where('email',$email)->whereIn('role',\App\Models\User::STAFF_ROLES)->lockForUpdate()->firstOrFail();
        $u->forceFill(['mfa_secret'=>null,'mfa_enabled_at'=>null,'mfa_last_step'=>null])->save();
        \App\Services\SecuritySession::revoke($u);
        \App\Services\SecuritySession::record($u->id,'mfa_reset_console');
    });
    $this->info('Authenticator reset; all sessions revoked. Staff must enroll again.');
    return 0;
})->purpose('Trusted-console recovery only after documented identity checks');
