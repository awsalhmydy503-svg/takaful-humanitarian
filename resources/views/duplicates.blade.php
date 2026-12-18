@extends('layout')
@section('title','مراجعة تشابه السجلات')
@section('content')
<div class="pagehead"><div><h1>مراجعة تشابه الأسر والأفراد</h1><div class="muted">فحص قبل التسجيل أو عند مراجعة بيانات الأسرة</div></div><a class="btn secondary" href="{{route('households.index')}}">السجل</a></div>
<div class="panel"><form method="post" action="{{route('duplicates.check')}}" class="fields">@csrf
<label>الاسم الكامل لرب الأسرة<input name="head_name" maxlength="180" autocomplete="off"></label>
<label>الاسم الكامل للزوج أو الزوجة<input name="spouse_name" maxlength="180" autocomplete="off"></label>
<label>رقم وثيقة رب الأسرة<input name="identity" maxlength="80" autocomplete="off"></label>
<label>رقم وثيقة الزوج أو الزوجة<input name="spouse_identity" maxlength="80" autocomplete="off"></label>
<div class="actions span3"><button>فحص السجل المركزي</button></div></form>
<p class="section-note">يفحص النظام الأسماء المطبّعة (بلا تشكيل واختلاف الألف والياء والتاء) وجميع وثائق الأفراد، ويعرض 20 مرشحًا على الأكثر. تشابه الاسم ليس دليلاً على أن السجلين لشخص واحد؛ القرار بيد الموظف المخول. لا تعرض أرقام الوثائق.</p></div>
@if($matches!==null)<div class="panel"><h2>نتائج المراجعة</h2><div class="tablewrap"><table><thead><tr><th>الأسرة</th><th>الفرد</th><th>الاسم</th><th>المنطقة الحالية</th><th>تشابه الاسم</th><th>مطابقة الوثيقة</th></tr></thead><tbody>
@forelse($matches as $m)<tr><td><a href="{{route('households.show',$m->household_id)}}">{{$m->household_code}}</a></td><td>{{$m->person_code}}</td><td>{{$m->full_name}}</td><td>{{$m->current_governorate}} / {{$m->current_district}}</td><td>{{round(100*(float)$m->similarity_score)}}%</td><td>{{$m->identity_match?'مطابقة بصمة':'—'}}</td></tr>@empty<tr><td colspan="6">لم تظهر سجلات مطابقة ضمن حدود الفحص. هذا لا يثبت عدم التكرار.</td></tr>@endforelse
</tbody></table></div></div>@endif
@endsection
