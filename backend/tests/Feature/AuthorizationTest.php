<?php
use App\Models\User;
use App\Models\StaffInvitation;

it('requires onboarding for all roles before operational access',function(){
    $patient=User::factory()->create();
    $this->actingAs($patient)->getJson('/api/me')->assertOk()->assertJsonPath('user.onboarding_complete',false);
    $this->postJson('/api/coverage',['payer'=>'philhealth','member_number'=>'DEMO'])->assertUnprocessable();
    $this->postJson('/api/staff/onboarding',[])->assertForbidden();
    foreach(['csr'=>'/api/csr/queue','admin'=>'/api/admin/staff'] as $role=>$path){
        $this->actingAs(User::factory()->{$role}()->create())->getJson($path)->assertUnprocessable();
        $this->postJson('/api/staff/onboarding',['phone'=>'00000000000','department'=>'Demo','acknowledgment'=>true])->assertCreated()->assertJsonPath('user.onboarding_complete',true);
        $this->getJson($path)->assertOk();
    }
    $this->actingAs(User::factory()->doctor()->create())->postJson('/api/staff/onboarding',['phone'=>'00000000000','department'=>'Demo','acknowledgment'=>true])->assertUnprocessable();
    $this->postJson('/api/staff/onboarding',['phone'=>'00000000000','department'=>'Demo','acknowledgment'=>true,'professional_registration'=>'DEMO'])->assertCreated();
});
it('restricts staff provisioning to onboarded administrators and allowed roles',function(){
    $payload=['name'=>'Synthetic Staff','email'=>'staff@sinichi.test','role'=>'csr'];
    $this->actingAs(User::factory()->patient()->onboarded()->create())->postJson('/api/admin/staff',$payload)->assertForbidden();
    $this->actingAs(User::factory()->admin()->onboarded()->create());
    $this->postJson('/api/admin/staff',array_replace($payload,['role'=>'admin']))->assertUnprocessable();
    $this->postJson('/api/admin/staff',array_replace($payload,['role'=>'billing']))->assertUnprocessable();
    $response=$this->postJson('/api/admin/staff',$payload)->assertCreated()->assertJsonPath('user.account_status','invited');
    $invitation=StaffInvitation::firstOrFail();
    expect($invitation->token_hash)->toBe(hash('sha256',$response->json('activation_code')));
    $this->getJson('/api/admin/staff')->assertOk()->assertJsonMissingPath('data.0.token_hash');
});
it('activates an invitation once and requires onboarding afterward',function(){
    $this->actingAs(User::factory()->admin()->onboarded()->create());
    $result=$this->postJson('/api/admin/staff',['name'=>'Demo CSR','email'=>'invite@sinichi.test','role'=>'csr'])->assertCreated();
    $this->withHeader('Referer','http://localhost:5173/')->postJson('/api/logout')->assertNoContent();
    auth()->forgetGuards();
    $data=['email'=>'invite@sinichi.test','code'=>$result->json('activation_code'),'password'=>'Synthetic-Password-123','password_confirmation'=>'Synthetic-Password-123'];
    $this->postJson('/api/activate',$data)->assertOk()->assertJsonPath('user.onboarding_complete',false)->assertJsonPath('user.role','csr');
    $this->getJson('/api/csr/queue')->assertUnprocessable();
    $this->postJson('/api/logout')->assertNoContent();
    auth()->forgetGuards();
    $this->postJson('/api/activate',$data)->assertUnprocessable();
});
it('denies suspended accounts and restricts admin status changes to staff',function(){
    $admin=User::factory()->admin()->onboarded()->create();
    $csr=User::factory()->csr()->onboarded()->create();
    $this->actingAs($admin)->patchJson('/api/admin/staff/'.$csr->id.'/status',['status'=>'suspended'])->assertOk();
    $this->patchJson('/api/admin/staff/'.$admin->id.'/status',['status'=>'suspended'])->assertNotFound();
    $this->actingAs($csr->fresh())->getJson('/api/csr/queue')->assertForbidden();
});
