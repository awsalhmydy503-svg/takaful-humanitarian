@extends('layout')
@section('title','الحوكمة والمراجعات')
@section('content')
<div class="pagehead"><div><h1>الحوكمة والمراجعات</h1><div class="muted">المراجعة الإنسانية وتوثيق القرارات</div></div></div>
<section class="panel"><h2>طلبات المراجعة المفتوحة</h2>@forelse($reviews as $r)<div style="padding:12px 0;border-bottom:1px solid #dbe5e8"><a href="{{route('households.show',$r->household_id)}}">{{$r->code}}</a><p>{{$r->reason}}</p><form method="post" action="{{route('reviews.resolve',$r->id)}}">@csrf<label>نتيجة المراجعة<textarea name="resolution" required></textarea></label><div class="actions"><button>توثيق القرار</button></div></form></div>@empty<p class="muted">لا توجد مراجعات مفتوحة.</p>@endforelse</section>
<section class="panel"><h2>سجل التدقيق</h2><div class="tablewrap"><table><thead><tr><th>الموظف</th><th>العملية</th><th>نوع السجل</th><th>الرقم</th><th>التاريخ</th></tr></thead><tbody>@forelse($logs as $l)<tr><td>{{$l->actor}}</td><td>{{$l->action}}</td><td>{{$l->entity_type}}</td><td>{{$l->entity_id}}</td><td>{{$l->created_at}}</td></tr>@empty<tr><td colspan="5">لا توجد عمليات مسجلة.</td></tr>@endforelse</tbody></table></div>{{$logs->links('pagination::simple-bootstrap-4')}}</section>
@endsection
