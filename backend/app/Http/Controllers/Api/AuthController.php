<?php
namespace App\Http\Controllers\Api;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController {
    public function register(Request $request) {
        $data = $request->validate(['name'=>'required|string|max:150','email'=>'required|email|max:254|unique:users,email','password'=>['required','confirmed','max:255',Password::min(12)]]);
        $user = User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        return response()->json(['user'=>$user->fresh()], 201);
    }
    public function login(Request $request) {
        $data = $request->validate(['email'=>'required|email','password'=>'required|string|max:255']);
        if (!Auth::guard('web')->attempt($data)) throw ValidationException::withMessages(['email'=>['Invalid credentials.']]);
        $request->session()->regenerate();
        return response()->json(['user'=>$request->user()]);
    }
    public function me(Request $request) { return response()->json(['user'=>$request->user()]); }
    public function logout(Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->noContent();
    }
}
