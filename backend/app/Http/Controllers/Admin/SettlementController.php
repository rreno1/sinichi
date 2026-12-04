<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\PasswordByteLimit;
use App\Services\Payments\SettlementReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SettlementController extends Controller
{
    public function index(SettlementReview $reviews): View
    {
        abort_unless($reviews->enabled(), 404);
        $payments = DB::table('consultation_payments as p')->join('consultations as c', 'c.id', '=', 'p.consultation_id')
            ->leftJoin('doctor_earnings as e', 'e.consultation_id', '=', 'p.consultation_id')
            ->leftJoin('sandbox_settlement_reviews as r', 'r.consultation_id', '=', 'p.consultation_id')
            ->orderByDesc('p.consultation_id')->paginate(25, [
                'p.consultation_id', 'p.reference', 'p.state', 'p.amount_minor', 'p.last_checked_at',
                'e.amount_minor as doctor_minor', 'e.state as earning_state', 'r.reviewed_at',
                'c.status as consultation_status',
            ]);

        return view('sinichi::admin.settlements', compact('payments'));
    }

    public function review(Request $request, SettlementReview $reviews, int $consultation): RedirectResponse
    {
        $v = Validator::make($request->only(['reference', 'observed_minor', 'password', 'confirmed']), [
            'reference' => ['required', 'string', 'regex:/\A[A-Za-z0-9_.:-]{1,100}\z/'],
            'observed_minor' => ['required', 'integer', 'min:1', 'max:10000000'],
            'password' => ['required', 'string', new PasswordByteLimit],
            'confirmed' => ['accepted'],
        ]);
        if ($v->fails() || ! Hash::check((string) $request->input('password'), $request->user()->password)) {
            return back()->withErrors(['review' => 'Check the reference, exact amount, confirmation and password.']);
        }
        $data = $v->validated();
        $reviews->review($request->user(), $consultation, $data['reference'], (int) $data['observed_minor']);

        return to_route('admin.settlements')->with('status', 'Sandbox statement review recorded. No funds were transferred.');
    }
}
