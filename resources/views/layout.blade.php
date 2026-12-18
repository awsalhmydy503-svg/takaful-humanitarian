<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>@yield('title','تكافل') | تكافل</title><link rel="stylesheet" href="{{asset('assets/app.css')}}"><link rel="stylesheet" href="{{asset('assets/institutional.css')}}"><meta name="theme-color" content="#102d3d"></head>
<body><a class="skip-link" href="#main-content">تجاوز القائمة إلى المحتوى</a><div class="shell"><aside class="side" aria-label="القائمة الجانبية">
<div class="brand"><span class="brand-mark" aria-hidden="true"></span><div>تكافل<small>النظام الموحد للمساعدات الإنسانية</small></div></div>
<div class="brand-divider"></div><nav class="nav" aria-label="التنقل الرئيسي"><div class="nav-label">مساحة العمل</div>
<a class="{{request()->routeIs('dashboard')?'active':''}}" href="{{route('dashboard')}}">لوحة المعلومات</a>
@if(auth()->user()->internal())<a class="{{request()->routeIs('households.*')?'active':''}}" href="{{route('households.index')}}">الأسر والمستفيدون</a>@endif
@if(in_array(auth()->user()->role,['admin','registrar','reviewer']))<a class="{{request()->routeIs('duplicates.*')?'active':''}}" href="{{route('duplicates.index')}}">مراجعة التشابه</a>@endif
@if(auth()->user()->internal())<a class="{{request()->routeIs('field.*')?'active':''}}" href="{{route('field.index')}}">المواقع والتقييمات</a>@endif
@if(in_array(auth()->user()->role,['admin','coordinator','reviewer']))<a class="{{request()->routeIs('coverage.*')?'active':''}}" href="{{route('coverage.index')}}">تنسيق التغطية 4Ws</a>@endif
@if(in_array(auth()->user()->role,['admin','registrar']))<a href="{{route('households.create')}}">تسجيل أسرة جديدة</a>@endif
@if(in_array(auth()->user()->role,['admin','coordinator','reviewer']))<a class="{{request()->routeIs('targeting.*')?'active':''}}" href="{{route('targeting.index')}}">فحص الاستهداف والإحالة</a><a class="{{request()->routeIs('reports.*')?'active':''}}" href="{{route('reports.index')}}">التقارير والإحصاء</a>@endif
@if(in_array(auth()->user()->role,['admin','coordinator','reviewer','partner']))<a class="{{request()->routeIs('referrals.*')?'active':''}}" href="{{route('referrals.index')}}">الإحالات والتوزيعات</a>@endif
@if(in_array(auth()->user()->role,['admin','coordinator']))<a class="{{request()->routeIs('settings')?'active':''}}" href="{{route('settings')}}">الجهات والمشاريع والسياسات</a><a class="{{request()->routeIs('governance')?'active':''}}" href="{{route('governance')}}">الحوكمة والمراجعات</a>@endif
</nav><div class="side-foot">الوحدة التنفيذية لإدارة النازحين<br>مكتب الشؤون الاجتماعية والعمل<br>الإصدار v0.5<div class="side-security-note">◆ وصول مؤسسي آمن · وفق صلاحيات المستخدم</div></div></aside>
<div><header class="top"><div class="identity"><span class="avatar" aria-hidden="true">ت</span><div><span class="user">{{auth()->user()->name}}</span><span class="muted"> · {{['admin'=>'مسؤول النظام','coordinator'=>'التنسيق','registrar'=>'التسجيل','reviewer'=>'التحقق','partner'=>'جهة شريكة'][auth()->user()->role]}}</span></div></div><form action="{{route('logout')}}" method="post">@csrf<button class="secondary" type="submit" aria-label="تسجيل الخروج من النظام">خروج</button></form></header>
<main class="main" id="main-content" tabindex="-1">
@if(session('success'))<div class="flash" role="status">{{session('success')}}</div>@endif
@if(session('rejected'))<div class="flash error"><ul>@foreach(session('rejected') as $message)<li>{{$message}}</li>@endforeach</ul></div>@endif
@if($errors->any())<div class="flash error" role="alert"><strong>يرجى مراجعة البيانات</strong><ul>@foreach($errors->all() as $error)<li>{{$error}}</li>@endforeach</ul></div>@endif
@yield('content')
<footer>تكافل · منصة تنسيق التدخلات الإنسانية • بيانات مقيدة بالصلاحيات</footer></main></div></div></body></html>
