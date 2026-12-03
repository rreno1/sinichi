<?php
namespace App\Services;
use App\Models\{IdentityVerification,User};
use Illuminate\Support\Facades\DB;
class IdentityRetentionService {
    public function purgeExpired():void{
        IdentityVerification::where('status','pending')->where('updated_at','<=',now()->subDays(7))->select('id','user_id')->chunkById(100,function($rows){
            foreach($rows as $row)DB::transaction(function()use($row){
                $user=User::withTrashed()->whereKey($row->user_id)->lockForUpdate()->first();
                if(!$user)return;
                $v=IdentityVerification::whereKey($row->id)->where('status','pending')->where('updated_at','<=',now()->subDays(7))->lockForUpdate()->first();
                if(!$v)return;
                $v->evidence()->delete();
                $v->update(['status'=>'resubmit','reason'=>'evidence_expired']);
                $v->audit(null,'evidence_expired');
            },3);
        });
    }
}
