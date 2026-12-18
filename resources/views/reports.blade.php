@extends('layout')
@section('title','التقارير الإحصائية')
@section('content')
<div class="pagehead"><div><h1>التقارير الإحصائية</h1><div class="muted">ملخص السجل المركزي والتدخلات المنفذة</div></div>@if(in_array(auth()->user()->role,['admin','coordinator']))<a class="btn secondary" href="{{route('reports.export',array_merge($filters,['from'=>$from,'to'=>$to]))}}">تصدير CSV إجمالي</a>@endif</div>
<div class="panel"><form method="get" class="fields">
<label>التوزيعات من<input type="date" name="from" value="{{$from}}" required></label>
<label>التوزيعات إلى<input type="date" name="to" value="{{$to}}" required></label>
<label>المحافظة الحالية<input name="governorate" value="{{request('governorate')}}"></label>
<label>المديرية الحالية<input name="district" value="{{request('district')}}"></label>
<div class="actions span3"><button>عرض التقرير</button><a class="btn secondary" href="{{route('reports.index')}}">إعادة الضبط</a></div>
</form></div>
<p class="section-note">إحصاء السجل والاحتياجات يمثل الوضع الحالي للأسر غير المؤرشفة (يشمل قيد التحقق). نطاق التاريخ يقتصر على عمليات التسليم، والموقع هو موقع الأسرة الحالي. المؤشرات قد تتداخل ولا تجمع معًا.</p>
<div class="grid g3" style="margin-bottom:16px">
@foreach(['الأسر المسجلة'=>$householdCount,'الأفراد المسجلون'=>$demographics->people,'الأيتام المسجلون'=>$demographics->orphans,'ذوو الإعاقة'=>$demographics->disability,'الأمراض المزمنة'=>$demographics->chronic,'خارج التعليم'=>$demographics->out_of_school] as $label=>$count)
<div class="stat"><div class="k">{{$label}}</div><div class="n">{{number_format($count)}}</div></div>
@endforeach
</div>
<div class="panel"><h2>الاحتياجات المفتوحة حسب القطاع</h2><div class="tablewrap"><table><thead><tr><th>القطاع</th><th>عدد الاحتياجات</th><th>عدد الأسر المميزة</th></tr></thead><tbody>
@forelse($needs as $n)<tr><td>{{$n->sector}}</td><td>{{$n->open_count}}</td><td>{{$n->households}}</td></tr>@empty<tr><td colspan="3">لا توجد احتياجات مطابقة.</td></tr>@endforelse
</tbody></table></div></div>
<div class="panel"><h2>التوزيعات المنفذة من {{$from}} إلى {{$to}}</h2><p class="section-note">عدد الأفراد المستهدفين مباشرة يستبعد التدخلات الأسرية؛ الأعداد المميزة لا تجمع عبر الصفوف لاحتمال استفادة الأسرة في أنواع تدخل مختلفة.</p><div class="tablewrap"><table><thead><tr><th>الجهة</th><th>القطاع</th><th>نوع التدخل</th><th>عمليات التسليم</th><th>الأسر المميزة</th><th>الأفراد المستهدفون مباشرة</th></tr></thead><tbody>
@forelse($deliveries as $d)<tr><td>{{$d->organization}}</td><td>{{$d->sector}}</td><td>{{$d->intervention}}</td><td>{{$d->events}}</td><td>{{$d->households}}</td><td>{{$d->persons}}</td></tr>@empty<tr><td colspan="6">لا توجد توزيعات موثقة ضمن الفترة.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
