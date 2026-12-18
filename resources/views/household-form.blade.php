@extends('layout')
@section('title','تسجيل أسرة')
@section('content')
<div class="pagehead"><div><h1>تسجيل أسرة جديدة</h1><div class="muted">البيانات الأولية لرب الأسرة والسكن والنزوح</div></div><a class="btn secondary" href="{{route('households.index')}}">السجل</a></div>
@include('geo-options')
<div class="actions" style="margin-bottom:12px"><a class="btn secondary" href="{{route('duplicates.index')}}">فحص تشابه الأسماء والوثائق قبل التسجيل</a></div>
<form method="post"  action="{{route('households.store')}}">@csrf
<section class="panel"><h2>رب الأسرة</h2><div class="fields">
<label>الاسم الكامل (حتى ستة أجزاء) *<input name="head_name" value="{{old('head_name')}}" required maxlength="180"></label>
<label>رقم التواصل<input name="phone" value="{{old('phone')}}" dir="ltr"></label>
<label>رقم الوثيقة إن وجد<input name="identity" dir="ltr" autocomplete="off"><span class="muted">يُحفظ بصمة مشفرة للمطابقة</span></label>
<label>الجنس<select name="sex"><option value="male">ذكر</option><option value="female">أنثى</option><option value="unknown">غير محدد</option></select></label>
<label>تاريخ الميلاد<input type="date" name="birth_date" value="{{old('birth_date')}}"></label>
<label>مستوى الدخل<select name="income_band"><option value="unknown">غير معروف</option><option value="none">بدون دخل</option><option value="low">منخفض</option><option value="medium">متوسط</option></select></label>
</div></section>
<section class="panel"><h2>الزوج / الزوجة (اختياري)</h2><div class="fields"><label>الاسم الكامل (حتى ستة أجزاء)<input name="spouse_name" maxlength="180"></label><label>رقم الوثيقة<input name="spouse_identity" autocomplete="off" maxlength="80" dir="ltr"></label></div></section>
<section class="panel"><h2>النزوح والإقامة</h2><div class="fields">
@foreach(['origin_governorate'=>'محافظة المنشأ','origin_district'=>'مديرية المنشأ','current_governorate'=>'محافظة الاستقرار','current_district'=>'مديرية الاستقرار'] as $k=>$v)<label>{{$v}} *<input name="{{$k}}" list="{{str_contains($k,'governorate')?'governorates':'taiz-districts'}}" value="{{old($k)}}" required></label>@endforeach
<label>الحي أو القرية<input name="current_locality" value="{{old('current_locality')}}"></label>
<label>الحالة<select name="displacement_status">@foreach(['displaced'=>'نازح','returned'=>'عائد','relocated'=>'منتقل','host'=>'مجتمع مضيف','other'=>'أخرى'] as $k=>$v)<option value="{{$k}}">{{$v}}</option>@endforeach</select></label>
<label>نوع السكن<select name="shelter">@foreach(['camp'=>'مخيم','rent'=>'مستأجر','host'=>'استضافة','own'=>'ملك','temporary'=>'مأوى مؤقت','other'=>'أخرى'] as $k=>$v)<option value="{{$k}}">{{$v}}</option>@endforeach</select></label>
<label>تاريخ المغادرة<input type="date" name="departure_on" value="{{old('departure_on')}}"></label><label>تاريخ الوصول<input type="date" name="arrival_on" value="{{old('arrival_on')}}"></label>
</div></section><div class="actions"><button>حفظ الأسرة</button><a class="btn secondary" href="{{route('households.index')}}">إلغاء</a></div></form>
@endsection
