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
    $data=\Illuminate\Support\Facades\Validator::make(['name'=>$name,'email'=>$email,'password'=>$password,'password_confirmation'=>$confirmation],['name'=>'required|string|max:150','email'=>'required|email|max:254|unique:users,email','password'=>['required','confirmed','max:255',\Illuminate\Validation\Rules\Password::min(12)]])->validate();
    $user=new \App\Models\User(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);
    $user->role='admin';
    $user->account_status='active';
    $user->save();
    $this->info('Administrator created. Sign in and complete onboarding.');
    return 0;
})->purpose('Provision the initial administrator through a trusted console');

\Illuminate\Support\Facades\Schedule::call(fn()=>app(\App\Services\DispatchService::class)->tick())->name('sinichi-dispatch')->everyTenSeconds()->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::call(fn()=>app(\App\Services\IdentityRetentionService::class)->purgeExpired())->name('sinichi-identity-retention')->hourly()->withoutOverlapping();
