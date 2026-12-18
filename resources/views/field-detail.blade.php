@extends('layout')
@section('title','تفاصيل التقييم الميداني')
@section('content')
<div class="pagehead"><div><h1>تفاصيل التقييم الميداني</h1><div class="muted">{{$assessment->assessed_on}} · {{$assessment->sector}}</div></div><a class="btn secondary" href="{{route('field.index')}}">العودة للتقييمات</a></div>
<div class="panel"><dl class="details"><div><dt>المحافظة / المديرية</dt><dd>{{$assessment->governorate}} / {{$assessment->district}}</dd></div><div><dt>الموقع</dt><dd>{{$assessment->site??$assessment->locality??'تقييم منطقة'}}</dd></div><div><dt>الأسر المقدّرة</dt><dd>{{$assessment->estimated_households??'غير معروف'}}</dd></div><div><dt>الأفراد المقدّرون</dt><dd>{{$assessment->estimated_persons??'غير معروف'}}</dd></div><div><dt>الأسر ذات الاحتياج</dt><dd>{{$assessment->estimated_households_with_need??'غير معروف'}}</dd></div><div><dt>الأولوية</dt><dd>{{[1=>'منخفض',2=>'متوسط',3=>'مرتفع',4=>'حرج'][$assessment->priority]}}</dd></div></dl><h2>فجوات الخدمات وملاحظات التقييم</h2><p style="white-space:pre-wrap">{{$notes??'لم تسجل ملاحظات.'}}</p></div>
@endsection
