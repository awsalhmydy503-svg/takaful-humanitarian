<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>دخول | تكافل</title><link rel="stylesheet" href="{{asset('assets/app.css')}}"></head><body>
<div class="login"><section class="login-intro"><div class="logo">ت</div><h1>تكافل</h1><p>النظام الموحد لإدارة النازحين والمستفيدين وتنسيق التدخلات الإنسانية.</p><p>الوحدة التنفيذية لإدارة النازحين<br>مكتب الشؤون الاجتماعية والعمل</p></section>
<section class="login-form"><div class="panel"><h2>تسجيل الدخول</h2><p class="section-note">للمستخدمين المعتمدين فقط.</p>@if($errors->any())<div class="flash error">@foreach($errors->all() as $e)<div>{{$e}}</div>@endforeach</div>@endif<form method="post" action="{{route('login.submit')}}">@csrf
<label>البريد الإلكتروني<input type="email" name="email" value="{{old('email')}}" required autocomplete="username" dir="ltr"></label>
<label>كلمة المرور<input type="password" name="password" required autocomplete="current-password"></label><button>دخول إلى النظام</button>
</form></div></section></div></body></html>
