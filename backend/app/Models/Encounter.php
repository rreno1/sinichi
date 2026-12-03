<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Encounter extends Model {
    use HasFactory;
    protected $fillable = ['user_id', 'coverage_id', 'dependent_id', 'service', 'concern', 'current_location'];
    protected $hidden=['doctor_fee_centavos','doctor_shift_id','csr_id'];
    public const ACTIVE=['queued','offered','reserved','consulting'];
    public function invoice(){return $this->hasOne(ConsultationInvoice::class);}
    public function doctorEarning(){return $this->hasOne(DoctorEarning::class);}
    public function clinicalDocuments(){return $this->hasMany(ClinicalDocument::class);}
    public function videoRoom(){return $this->hasOne(VideoRoom::class);}
    public function clinicalNote(){return $this->hasOne(ClinicalNote::class);}
    public function consultationConsent(){return $this->hasOne(ConsultationConsent::class);}
    public function billingDraft(){return $this->hasOne(BillingDraft::class);}
    public function doctor(){return $this->belongsTo(User::class,'doctor_id');}
    public function user() { return $this->belongsTo(User::class); }
    public function dependent() { return $this->belongsTo(Dependent::class); }
    public function coverage() { return $this->belongsTo(Coverage::class); }
    public function assistanceRequests() { return $this->hasMany(AssistanceRequest::class); }
    protected function casts(): array { return ['concern' => 'encrypted', 'current_location' => 'encrypted','offer_expires_at'=>'datetime','connection_deadline'=>'datetime','accepted_at'=>'datetime','doctor_fee_centavos'=>'integer']; }
}
