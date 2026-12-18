@extends('layout')
@section('title','لوحة المعلومات')
@section('content')
<div class="pagehead"><div><h1>لوحة المعلومات</h1><div class="muted">متابعة السجل الموحد والتدخلات المعتمدة</div></div><span class="muted">{{now()->format('Y-m-d')}}</span></div>
<div class="hero"><div><h2>مرحبًا، {{auth()->user()->name}}</h2><p>{{$partner?'تابع الإحالات المسندة إلى مؤسستك ووثّق الاستفادة.':'تابع الاحتياجات والتغطية والإحالات عبر قاعدة البيانات الموحدة.'}}</p></div>@if(in_array(auth()->user()->role,['admin','registrar']))<a href="{{route('households.create')}}" class="btn secondary">+ تسجيل أسرة</a>@endif</div>
<div class="grid g3">
@foreach(['households'=>'الأسر المسجلة','persons'=>'إجمالي الأفراد','needs'=>'الاحتياجات المفتوحة','organizations'=>'الجهات النشطة','reserved'=>'الإحالات المحجوزة','delivered'=>'التدخلات المنفذة'] as $key=>$label)
@if($counts[$key]!==null)<div class="stat"><div class="k">{{$label}}</div><div class="n">{{number_format($counts[$key])}}</div></div>@endif
@endforeach
</div><div style="height:20px"></div>
@if(!$partner)<div class="grid g2"><section class="panel"><h2>الاحتياجات حسب القطاع</h2>@php($max=max(1,$sectors->max('total')??0))
@foreach($sectors as $sector)<div class="barrow"><span>{{$sector->name}}</span><div class="track"><div class="fill" style="width:{{100*$sector->total/$max}}%"></div></div><b>{{$sector->total}}</b></div>@endforeach
</section><section class="panel"><h2>مسار العمل</h2><div class="stack"><div class="badge info">1. التسجيل والتحقق</div><div class="badge info">2. تقييم الاحتياجات</div><div class="badge info">3. التحقق من الأهلية والإحالة</div><div class="badge info">4. التنفيذ وتوثيق الاستفادة</div><div class="badge info">5. المتابعة وإعادة الأهلية</div></div><p class="section-note">الأهلية مرتبطة بنوع التدخل المحدد، وليست منعًا عامًا من جميع المساعدات.</p></section></div>@endif
@endsection
