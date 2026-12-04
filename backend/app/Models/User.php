<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token','security_epoch','mfa_secret','mfa_enabled_at','mfa_last_step'];
    public const STAFF_ROLES = ['csr','doctor','admin'];
    public function doctorShifts(){return $this->hasMany(DoctorShift::class,'doctor_id');}
    public function doctorAvailability(){return $this->hasOne(DoctorAvailability::class,'doctor_id');}
    public function staffProfile() { return $this->hasOne(StaffProfile::class); }
    public function staffInvitation() { return $this->hasOne(StaffInvitation::class); }
    public function onboardingComplete(): bool {
        if ($this->role==='patient') return $this->patientProfile()->whereNotNull('address')->exists();
        if (!in_array($this->role,self::STAFF_ROLES,true)) return false;
        return $this->staffProfile()->exists();
    }
    public function requiresStaffMfa(): bool {
        if (!in_array($this->role,self::STAFF_ROLES,true)) return false;

        // This exception belongs only to the password-protected team sandbox.
        // Neither a request host header nor an environment name alone enables it.
        return !(app()->environment('local')
            && config('app.url') === 'https://deft-gray-finch-93.hostingersite.com'
            && str_ends_with(strtolower($this->email), '@sinichi.test'));
    }
    public function accountSummary(): array {
        return ['id'=>$this->id,'name'=>$this->name,'email'=>$this->email,'role'=>$this->role,
            'account_status'=>$this->account_status,'onboarding_complete'=>$this->onboardingComplete(),'email_verified'=>(bool)$this->email_verified_at,'mfa_required'=>$this->requiresStaffMfa(),'mfa_enrolled'=>$this->requiresStaffMfa()&&(bool)$this->mfa_enabled_at];
    }
    public function identityVerification(){return $this->hasOne(IdentityVerification::class);}
    public function identityApproved():bool{return $this->identityVerification()->where('status','approved')->exists();}
    public function verifiedPhilHealth():bool{
        return $this->identityApproved() && $this->coverages()->where('payer','philhealth')->where('verification_status','verified')->exists();
    }
    public function healthProfile(){return $this->hasOne(PatientHealthProfile::class);}
    public function patientProfile() { return $this->hasOne(PatientProfile::class); }
    public function coverages() { return $this->hasMany(Coverage::class); }
    public function dependents() { return $this->hasMany(Dependent::class); }
    public function encounters() { return $this->hasMany(Encounter::class); }
    protected function casts(): array { return ['password' => 'hashed', 'email_verified_at' => 'datetime','security_epoch'=>'integer','mfa_secret'=>'encrypted','mfa_enabled_at'=>'datetime','mfa_last_step'=>'integer']; }
}
