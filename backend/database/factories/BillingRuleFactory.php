<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class BillingRuleFactory extends Factory {
    public function definition():array{return ['clinic_code'=>'DEMO-CLINIC','clinic_name'=>'Synthetic clinic','provider_type'=>'private','effective_from'=>now('Asia/Manila')->toDateString(),'review_due_on'=>now('Asia/Manila')->addDays(30)->toDateString(),'approved_copay_centavos'=>20000,'annual_cap_centavos'=>90000,'source_url'=>'https://www.philhealth.gov.ph/advisories/2026/PA2026-0003.pdf','issuance'=>'Synthetic scenario; Advisory 2026-0003','partner_reference'=>'DEMO-NOT-A-REAL-PARTNERSHIP','created_by'=>User::factory()->admin()->onboarded()];}
}
