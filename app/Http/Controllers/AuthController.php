<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
class AuthController {
 public function show(Request $r){
  if(config('app.demo_enabled') && !$r->boolean('official')) return redirect()->route('demo');
  return view('login');
 }
 public function login(Request $r){
  $v=$r->validate(['email'=>'required|email|max:255','password'=>'required|string|max:72']);
  $email=strtolower($v['email']); $key='login:'.hash('sha256',$email.'|'.$r->ip());
  if(RateLimiter::tooManyAttempts($key,5)) throw ValidationException::withMessages(['email'=>'محاولات كثيرة، حاول بعد دقيقة.']);
  if(!Auth::attempt(['email'=>$email,'password'=>$v['password'],'active'=>true],false)){
   RateLimiter::hit($key,60); throw ValidationException::withMessages(['email'=>'بيانات الدخول غير صحيحة.']);
  }
  RateLimiter::clear($key); $r->session()->regenerate(); return redirect()->intended(route('dashboard'));
 }
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('login');}
}
