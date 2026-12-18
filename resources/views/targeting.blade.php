@extends('layout')
@section('title','فحص الاستهداف')
@section('content')
<div class="pagehead"><div><h1>فحص الاستهداف والإحالة</h1><div class="muted">مطابقة الاحتياجات مع المشروع بتاريخ {{$day}}</div></div></div>
<div class="panel"><form method="get" class="fields">
<label class="span2">المشروع ونوع التدخل<select name="project_id" required><option value="">اختر المشروع</option>@foreach($projects as $p)<option value="{{$p->id}}" @selected(request('project_id')==$p->id)>{{$p->organization}} — {{$p->name}} ({{$p->intervention}})</option>@endforeach</select></label>
<label>المحافظة<input name="governorate" value="{{request('governorate')}}"></label>
<label>المديرية<input name="district" value="{{request('district')}}"></label>
<label>الأولوية<select name="priority"><option value="">الكل</option>@foreach([4=>'حرج',3=>'مرتفع',2=>'متوسط',1=>'منخفض'] as $k=>$v)<option value="{{$k}}" @selected(request('priority')==$k)>{{$v}}</option>@endforeach</select></label>
<label>حالة الفحص<select name="state"><option value="">جميع الحالات</option>@foreach(['available'=>'متاح للمراجعة والإحالة','reserved'=>'محجوز لدى جهة','delivered'=>'استفاد — ضمن فترة المنع','review'=>'يتطلب تحققًا'] as $k=>$v)<option value="{{$k}}" @selected(request('state')===$k)>{{$v}}</option>@endforeach</select></label>
<div class="actions span3"><button>فحص السجلات</button><a class="btn secondary" href="{{route('targeting.index')}}">إعادة الضبط</a></div>
</form></div>
@if($project)
<div class="grid g3" style="margin-bottom:16px">
<div class="stat"><div class="k">السجلات المطابقة للفلاتر</div><div class="n">{{$rows->total()}}</div></div>
<div class="stat"><div class="k">السعة المتبقية للمشروع</div><div class="n">{{$remaining}}</div></div>
<div class="stat"><div class="k">مستوى الاستهداف</div><div class="n">{{$project->scope==='person'?'فرد':'أسرة'}}</div></div>
</div>
<div class="panel">
@php($canRefer=in_array(auth()->user()->role,['admin','coordinator']))
<p class="section-note">الفحص يعرض التداخل في نوع التدخل نفسه عبر جميع الجهات. الإتاحة لا تعني اعتماد الاستفادة تلقائيًا؛ يراجع المسؤول الطلب ويحدد السجلات ثم يحجز الإحالة. يعاد الفحص عند الحجز.</p>
@if($canRefer)<form method="post" action="{{route('targeting.reserve')}}">@csrf<input type="hidden" name="project_id" value="{{$project->id}}"><div class="actions"><button @disabled($remaining===0)>حجز إحالات السجلات المحددة</button><span class="muted">الاختيار يخص الصفحة الحالية فقط.</span></div>@endif
<div class="tablewrap"><table><thead><tr>@if($canRefer)<th>اختيار</th>@endif<th>رقم الأسرة / الفرد</th><th>موقع الاستقرار</th><th>الأولوية</th><th>الحالة الحالية</th><th>الجهة والفترة الحالية</th><th>آخر استفادة سابقة</th></tr></thead><tbody>
@forelse($rows as $row)
<tr>
@if($canRefer)<td><input type="checkbox" name="recipients[]" value="{{$project->scope==='person'?$row->person_id:$row->household_id}}" @disabled($row->state!=='available'||$remaining===0) aria-label="اختيار {{$row->person_code??$row->household_code}}"></td>@endif
<td><a href="{{route('households.show',$row->household_id)}}">{{$row->household_code}}</a>@if($row->person_code)<div class="muted">{{$row->person_code}}</div>@endif</td>
<td>{{$row->current_governorate}} / {{$row->current_district}}</td><td>{{[4=>'حرج',3=>'مرتفع',2=>'متوسط',1=>'منخفض'][$row->priority]}}</td>
<td><span class="badge {{['available'=>'good','reserved'=>'warn','delivered'=>'bad','review'=>'warn'][$row->state]}}">{{['available'=>'متاح للفحص','reserved'=>'محجوز','delivered'=>'فترة منع التكرار','review'=>'يتطلب تحققًا'][$row->state]}}</span></td>
<td>@if($row->current_organization){{$row->current_organization}}<div class="muted">من {{$row->effective_from}}</div><div class="muted">إعادة الإتاحة {{$row->eligible_on}}</div>@else — @endif</td>
<td>@if($row->previous_delivery){{$row->previous_organization}}<div class="muted">استفاد {{$row->previous_delivery}}</div><div class="muted">إعادة الإتاحة {{$row->previous_eligibility}}</div>@else لا توجد استفادة موثقة @endif</td>
</tr>
@empty<tr><td colspan="{{$canRefer?7:6}}">لا توجد احتياجات مفتوحة تطابق الفلاتر.</td></tr>@endforelse
</tbody></table></div>
@if($canRefer)</form>@endif
{{$rows->links('pagination::simple-bootstrap-4')}}
</div>
@elseif(request('project_id'))<div class="panel">المشروع غير نشط أو خارج الفترة أو لم تعتمد سياسته.</div>@else<div class="panel">اختر مشروعًا نشطًا لعرض الاحتياجات المطابقة وحالة الاستفادة.</div>@endif
@endsection
