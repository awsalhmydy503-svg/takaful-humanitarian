<section id="fsl" class="panel"><h2>تقييم الأمن الغذائي وسبل العيش</h2>
<p class="section-note">مؤشرات تقييم مسجلة ومبلّغ عنها؛ ليست حسابًا معياريًا لمقياس HHS ولا قرار أهلية آليًا. الإفادة السابقة تُراجع مقابل سجل التسليم الموحد.</p>
@php($yesNo=fn($v)=>$v===null?'غير معروف':($v?'نعم':'لا'))
<div class="tablewrap"><table><thead><tr><th>التاريخ</th><th>تأثر الدخل</th><th>أيام دون غذاء (30 يومًا)</th><th>صعوبة الوصول للسوق</th><th>الغذاء المتاح (أيام)</th><th>مساعدة مبلغ عنها آخر 6 أشهر</th></tr></thead><tbody>
@forelse($fsl as $a)<tr><td>{{$a->assessed_on}}</td><td>{{$yesNo($a->income_disrupted)}}</td><td>{{$a->days_without_food_30d??'—'}}</td><td>{{$yesNo($a->difficulty_accessing_market)}}</td><td>{{$a->food_available_days??'—'}}</td><td>{{$yesNo($a->prior_food_aid_6m)}}<div class="muted">{{$a->prior_aid_org}}</div></td></tr>@empty<tr><td colspan="6">لم يسجل تقييم غذائي بعد.</td></tr>@endforelse
</tbody></table></div></section>
@if($canEdit)<details class="panel"><summary>إضافة تقييم غذائي ومعيشي</summary><form method="post" class="fields" action="{{route('households.fsl',$house->id)}}">@csrf
<label>تاريخ التقييم<input type="date" name="assessed_on" value="{{$today}}" required></label>
@foreach(['income_disrupted'=>'هل تأثر مصدر الدخل؟','difficulty_accessing_market'=>'هل يصعب الوصول إلى السوق؟','prior_food_aid_6m'=>'هل أبلغت الأسرة باستلام غذاء آخر 6 أشهر؟'] as $key=>$label)<label>{{$label}}<select name="{{$key}}"><option value="">غير معروف</option><option value="1">نعم</option><option value="0">لا</option></select></label>@endforeach
<label>أيام دون غذاء خلال 30 يومًا<input name="days_without_food_30d" type="number" min="0" max="30"></label>
<label>أيام الغذاء المتاح<input name="food_available_days" type="number" min="0" max="365"></label>
<label>الجهة التي أبلغت الأسرة أنها قدمت المساعدة<input name="prior_aid_org" maxlength="180"></label><label>ملاحظات سرية<textarea name="notes" maxlength="2000"></textarea></label><div><button>حفظ التقييم الغذائي</button></div></form></details>@endif
