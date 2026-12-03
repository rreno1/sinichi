<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffController extends Controller {
    public function index(Request $request) {
        $staff=User::whereIn('role',['csr','doctor'])->select('id','name','email','role','account_status','created_at')->withExists('staffProfile')->latest()->paginate(20);
        return response()->json($staff);
    }
    private function invite(User $user,int $admin): array {
        $code=bin2hex(random_bytes(32));
        $expires=now()->addHours(24);
        $user->staffInvitation()->updateOrCreate([],['created_by'=>$admin,'token_hash'=>hash('sha256',$code),'expires_at'=>$expires,'accepted_at'=>null]);
        return ['user'=>$user->accountSummary(),'activation_code'=>$code,'expires_at'=>$expires->toIso8601String()];
    }
    public function store(Request $request) {
        if(is_string($request->input('email'))) $request->merge(['email'=>strtolower(trim($request->input('email')))]);
        $data=$request->validate(['name'=>'required|string|max:150','email'=>'required|email|max:254|unique:users,email','role'=>['required',Rule::in(['csr','doctor'])]]);
        $result=DB::transaction(function() use($request,$data){
            $user=new User(['name'=>$data['name'],'email'=>$data['email'],'password'=>Str::random(64)]);
            $user->role=$data['role'];
            $user->account_status='invited';
            $user->save();
            return $this->invite($user,$request->user()->id);
        });
        return response()->json($result,201);
    }
    public function reissue(Request $request,int $id) {
        return response()->json(DB::transaction(function() use($request,$id){
            $user=User::whereIn('role',['csr','doctor'])->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($user->account_status==='invited',409,'Only pending invitations can be reissued.');
            return $this->invite($user,$request->user()->id);
        }));
    }
    public function status(Request $request,int $id) {
        $data=$request->validate(['status'=>['required',Rule::in(['active','suspended'])]]);
        return response()->json(app(\App\Services\DispatchService::class)->transaction(function() use($id,$data,$request){
            $user=User::whereIn('role',['csr','doctor'])->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($user->account_status==='invited',409,'Activate the invitation first.');
            if($user->account_status===$data['status'])return ['user'=>$user->accountSummary()];
            $user->account_status=$data['status'];
            $user->save();
            \App\Services\SecuritySession::revoke($user);
            \App\Services\SecuritySession::record($user->id,'account_'.$data['status']);
            if($data['status']==='suspended'&&$user->role==='doctor')$user->doctorAvailability()->update(['online'=>false]);
            app(\App\Services\DispatchService::class)->sweep();
            return ['user'=>$user->accountSummary()];
        }));
    }
}
