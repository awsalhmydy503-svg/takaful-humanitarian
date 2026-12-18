<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
Artisan::command('takaful:admin {email?}', function () {
  $email=$this->argument('email') ?: $this->ask('Email');
  $name=$this->ask('Display name');
  $password=$this->secret('Password (at least 12 characters)');
  $confirm=$this->secret('Confirm password');
  $v=Validator::make(compact('email','name','password'),['email'=>'required|email|unique:users,email','name'=>'required|string|max:120','password'=>'required|string|min:12|max:72']);
  if($v->fails() || $password!==$confirm){$this->error('Invalid details or mismatched password.');return 1;}
  User::create(['email'=>strtolower($email),'name'=>$name,'password'=>Hash::make($password),'role'=>'admin','active'=>true]);
  $this->info('Administrator created.'); return 0;
})->purpose('Create an administrator without hardcoded credentials');

Artisan::command('takaful:bootstrap-admin', function () {
  if (getenv('TAKAFUL_BOOTSTRAP_ADMIN') !== '1') {
    $this->error('Bootstrap is disabled; set the one-time environment flag explicitly.');
    return 1;
  }
  $email=strtolower(trim((string)getenv('TAKAFUL_BOOTSTRAP_EMAIL')));
  $name=trim((string)getenv('TAKAFUL_BOOTSTRAP_NAME'));
  $password=(string)getenv('TAKAFUL_BOOTSTRAP_PASSWORD');
  try {
    $result=\Illuminate\Support\Facades\DB::transaction(function () use ($email,$name,$password) {
      \Illuminate\Support\Facades\DB::statement('SELECT pg_advisory_xact_lock(72139711)');
      // Never overwrite a pre-existing admin or its credentials.
      if (User::where('role','admin')->exists()) return 'existing';
      $valid=Validator::make(compact('email','name','password'),['email'=>'required|email|max:255|unique:users,email','name'=>'required|string|max:120','password'=>'required|string|min:16|max:72']);
      if ($valid->fails() || strlen($password)>72) return 'invalid';
      User::create(['email'=>$email,'name'=>$name,'password'=>Hash::make($password),'role'=>'admin','active'=>true]);
      return 'created';
    });
  } catch (\Throwable $e) {
    $this->error('Bootstrap failed. Verify database connectivity and role permissions.');
    return 1;
  }
  if ($result==='invalid') { $this->error('Invalid one-time administrator settings.'); return 1; }
  $this->info($result==='created'?'Initial administrator created. Remove bootstrap variables immediately.':'Administrator already exists; no change made. Remove bootstrap variables.');
  return 0;
})->purpose('One-time initial administrator using private hosting environment variables');
