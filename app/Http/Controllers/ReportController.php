<?php
namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\Eligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController
{
    public function index(Request $request)
    {
        $data = $this->report($request);
        return view('reports',$data);
    }

    public function export(Request $request)
    {
        $data = $this->report($request);
        Audit::record($request->user()->id,'report.export','report',0,['format'=>'csv']);
        return response()->streamDownload(function() use($data) {
            $out=fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            $write=function(array $row) use($out) {
                // Prevent spreadsheet formula injection from editable geographic/organization names.
                $safe=array_map(fn($value)=>is_string($value)&&preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$value)?"'".$value:$value,$row);
                fputcsv($out,$safe,',','"','');
            };
            $write(['تقرير إجمالي — تكافل','من',$data['from'],'إلى',$data['to']]);
            $write(['المحافظة',$data['filters']['governorate']??'الكل','المديرية',$data['filters']['district']??'الكل']);
            $write(['السجل الحالي','الأسر','الأفراد','الأيتام المسجلون','ذوو الإعاقة','الأمراض المزمنة','خارج التعليم']);
            $write(['الإجمالي',$data['householdCount'],$data['demographics']->people,$data['demographics']->orphans,$data['demographics']->disability,$data['demographics']->chronic,$data['demographics']->out_of_school]);
            $write([]);
            $write(['قطاع الاحتياج','الاحتياجات المفتوحة','الأسر ذات الاحتياج']);
            foreach($data['needs'] as $n)$write([$n->sector,$n->open_count,$n->households]);
            $write([]);
            $write(['الجهة','القطاع','نوع التدخل','مرات التسليم','الأسر المستفيدة المميزة','الأفراد المستهدفون مباشرة']);
            foreach($data['deliveries'] as $d)$write([$d->organization,$d->sector,$d->intervention,$d->events,$d->households,$d->persons]);
            fclose($out);
        },'takaful_summary_'.$data['from'].'_'.$data['to'].'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }

    private function report(Request $request): array
    {
        $filters=$request->validate([
            'from'=>'nullable|date_format:Y-m-d',
            'to'=>'nullable|date_format:Y-m-d|before_or_equal:today',
            'governorate'=>'nullable|string|max:100',
            'district'=>'nullable|string|max:100',
        ]);
        $to=$filters['to']??Eligibility::today()->toDateString();
        $from=$filters['from']??\Carbon\CarbonImmutable::parse($to)->startOfMonth()->toDateString();
        if($from>$to) throw \Illuminate\Validation\ValidationException::withMessages(['from'=>'تاريخ البداية يجب ألا يتجاوز تاريخ النهاية.']);
        // Current location, not the geographic location at the time of past delivery.
        $region=fn($q)=>$q->where('h.verification_status','<>','archived')
            ->when($filters['governorate']??null,fn($a,$v)=>$a->where('h.current_governorate',$v))
            ->when($filters['district']??null,fn($a,$v)=>$a->where('h.current_district',$v));
        $householdCount=$region(DB::table('households as h'))->count();
        $demographics=$region(DB::table('persons as p')->join('households as h','h.id','=','p.household_id'))
            ->selectRaw("count(*) as people, count(*) filter (where p.orphan) as orphans, count(*) filter (where p.disability) as disability, count(*) filter (where p.chronic_condition) as chronic, count(*) filter (where p.education_status='out_of_school') as out_of_school")->first();
        $needs=$region(DB::table('needs as n')->join('households as h','h.id','=','n.household_id')->join('sectors as s','s.id','=','n.sector_id'))
            ->where('n.status','open')->groupBy('s.id','s.name')
            ->selectRaw('s.name as sector,count(*) as open_count,count(distinct h.id) as households')
            ->orderByDesc('open_count')->get();
        $deliveries=$region(DB::table('assistance_events as a')->join('households as h','h.id','=','a.household_id')
            ->join('projects as p','p.id','=','a.project_id')->join('organizations as o','o.id','=','p.organization_id')
            ->join('sectors as s','s.id','=','p.sector_id')->join('intervention_types as t','t.id','=','a.intervention_type_id'))
            ->where('a.status','delivered')->whereBetween('a.delivered_on',[$from,$to])
            ->groupBy('o.id','o.name','s.id','s.name','t.id','t.name')
            ->selectRaw('o.name as organization,s.name as sector,t.name as intervention,count(*) as events,count(distinct h.id) as households,count(distinct a.person_id) as persons')
            ->orderBy('o.name')->orderBy('s.name')->get();
        return compact('filters','from','to','householdCount','demographics','needs','deliveries');
    }
}
