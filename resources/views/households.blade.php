@extends('layout')
@section('title','الأسر والمستفيدون')
@section('content')
<div class="pagehead"><div><h1>الأسر والمستفيدون</h1><div class="muted">{{$houses->total()}} أسرة مطابقة للتصفية</div></div>@if(in_array(auth()->user()->role,['admin','registrar']))<a class="btn" href="{{route('households.create')}}">+ تسجيل أسرة</a>@endif</div>
<div class="panel"><form method="get" class="fields">
<label>البحث بالاسم أو الرمز<input name="q" value="{{request('q')}}"></label>
<label>المحافظة<input name="governorate" value="{{request('governorate')}}"></label>
<label>المديرية<input name="district" value="{{request('district')}}"></label>
<label>قطاع الاحتياج<select name="sector"><option value="">الكل</option>@foreach($sectors as $s)<option value="{{$s->id}}" @selected(request('sector')==$s->id)>{{$s->name}}</option>@endforeach</select></label>
<label>درجة الأولوية<select name="priority"><option value="">الكل</option>@foreach([4=>'حرج',3=>'مرتفع',2=>'متوسط',1=>'منخفض'] as $k=>$v)<option value="{{$k}}" @selected(request('priority')==$k)>{{$v}}</option>@endforeach</select></label>
<label>التحقق<select name="verified"><option value="">الكل</option>@foreach(['verified'=>'معتمد','pending'=>'بانتظار المراجعة','review'=>'قيد المراجعة','archived'=>'مؤرشف'] as $k=>$v)<option value="{{$k}}" @selected(request('verified')===$k)>{{$v}}</option>@endforeach</select></label>
<div class="actions span3"><button>تصفية</button><a class="btn secondary" href="{{route('households.index')}}">إعادة الضبط</a></div>
</form></div>
<div class="panel"><h2>سجل الأسر</h2>
@php($canRefer=in_array(auth()->user()->role,['admin','coordinator']))
@if($canRefer)<form method="post" action="{{route('referrals.bulk')}}">@csrf<div class="actions"><label>إحالة جماعية إلى مشروع<select name="project_id" required><option value="">اختر المشروع</option>@foreach($projects as $p)<option value="{{$p->id}}">{{$p->name}} — {{$p->organization}}</option>@endforeach</select></label><button>إحالة المحددة</button><p class="section-note">كل أسرة تُفحص قبل الإحالة؛ يوضح النظام أسباب الرفض.</p></div>@endif
<div class="tablewrap"><table><thead><tr>@if($canRefer)<th>اختيار</th>@endif<th>الرقم الموحد</th><th>رب الأسرة</th><th>منطقة الاستقرار</th><th>الأفراد</th><th>التحقق</th><th></th></tr></thead><tbody>
@forelse($houses as $h)<tr>@if($canRefer)<td><input type="checkbox" name="households[]" value="{{$h->id}}" aria-label="اختيار {{$h->code}}"></td>@endif<td class="nowrap">{{$h->code}}</td><td>{{$h->head_name}}</td><td>{{$h->current_governorate}} / {{$h->current_district}}</td><td>{{$h->members}}</td><td><span class="badge {{$h->verification_status==='verified'?'good':'warn'}}">{{['verified'=>'معتمد','pending'=>'بانتظار التحقق','review'=>'مراجعة','archived'=>'مؤرشف'][$h->verification_status]}}</span></td><td><a href="{{route('households.show',$h->id)}}">فتح الملف</a></td></tr>
@empty<tr><td colspan="7">لا توجد نتائج مطابقة.</td></tr>@endforelse</tbody></table></div>@if($canRefer)</form>@endif
{{$houses->links('pagination::simple-bootstrap-4')}}</div>
@endsection
