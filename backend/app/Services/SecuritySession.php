<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class SecuritySession{
    public static function bind(Request $r,User $u):void{
        $r->session()->put(['security_user'=>$u->id,'security_epoch'=>(int)$u->security_epoch,'security_started'=>now()->timestamp]);
    }
    public static function record(?int $id,string $action):void{
        DB::table('security_events')->insert(['user_id'=>$id,'action'=>$action,'created_at'=>now()]);
    }
    public static function revoke(User $u,?string $except=null):void{
        $u->increment('security_epoch');$u->tokens()->delete();
        if(config('session.driver')==='database'){
            $q=DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id',$u->id);
            if($except)$q->where('id','!=',$except);
            $q->delete();
        }
    }
}
