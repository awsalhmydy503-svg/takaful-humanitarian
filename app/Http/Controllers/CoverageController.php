<?php
namespace App\Http\Controllers;

use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CoverageController
{
    public function index(Request $request)
    {
        $v=$request->validate(['governorate'=>'nullable|string|max:100','district'=>'nullable|string|max:100','sector_id'=>'nullable|exists:sectors,id','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        if(!empty($v['from'])&&!empty($v['to'])&&$v['from']>$v['to']) throw ValidationException::withMessages(['to'=>'نهاية الفترة تسبق البداية.']);
        $plans=DB::table('coverage_plans as c')->join('projects as p','p.id','=','c.project_id')->join('organizations as o','o.id','=','p.organization_id')->join('sectors as s','s.id','=','p.sector_id')->leftJoin('field_sites as f','f.id','=','c.site_id')
            ->select('c.*','p.name as project','o.name as organization','s.name as sector','f.name as site')
            ->selectRaw('(SELECT count(*) FROM coverage_plans c2 JOIN projects p2 ON p2.id=c2.project_id WHERE c2.id<>c.id AND p2.organization_id<>p.organization_id AND p2.sector_id=p.sector_id AND c2.governorate=c.governorate AND c2.district=c.district AND c2.starts_on<=c.ends_on AND c2.ends_on>=c.starts_on AND p2.status<>\'closed\') AS overlap_count')
            ->when($v['governorate']??null,fn($q,$x)=>$q->where('c.governorate',$x))
            ->when($v['district']??null,fn($q,$x)=>$q->where('c.district',$x))
            ->when($v['sector_id']??null,fn($q,$x)=>$q->where('p.sector_id',$x))
            ->when($v['from']??null,fn($q,$x)=>$q->where('c.ends_on','>=',$x))
            ->when($v['to']??null,fn($q,$x)=>$q->where('c.starts_on','<=',$x))
            ->orderByDesc('c.starts_on')->orderByDesc('c.id')->paginate(30)->withQueryString();
        $projects=DB::table('projects as p')->join('organizations as o','o.id','=','p.organization_id')->where('p.status','active')->where('o.active',true)->select('p.id','p.name','o.name as organization')->orderBy('o.name')->get();
        $sites=DB::table('field_sites')->orderBy('name')->get();$sectors=DB::table('sectors')->get();
        return view('coverage',compact('plans','projects','sites','sectors'));
    }

    public function store(Request $request)
    {
        $v=$request->validate([
            'project_id'=>'required|exists:projects,id','site_id'=>'nullable|exists:field_sites,id',
            'governorate'=>'required_without:site_id|nullable|string|max:100','district'=>'required_without:site_id|nullable|string|max:100','locality'=>'nullable|string|max:180',
            'target_group'=>'required|in:displaced,returned,host,mixed,other','modality'=>'required|in:cash,voucher,in_kind,service',
            'target_households'=>'required|integer|min:0|max:1000000','starts_on'=>'required|date_format:Y-m-d','ends_on'=>'required|date_format:Y-m-d|after_or_equal:starts_on',
        ]);
        DB::transaction(function()use($request,$v){
            $p=DB::table('projects')->where('id',$v['project_id'])->lockForUpdate()->first();
            if(!$p||$p->status!=='active'||!DB::table('organizations')->where('id',$p->organization_id)->where('active',true)->exists()) throw ValidationException::withMessages(['project_id'=>'المشروع والجهة يجب أن يكونا نشطين.']);
            if($v['starts_on']<$p->starts_on||$v['ends_on']>$p->ends_on) throw ValidationException::withMessages(['starts_on'=>'الفترة يجب أن تقع داخل فترة المشروع.']);
            if(!empty($v['site_id'])){
                $site=DB::table('field_sites')->find($v['site_id']);abort_unless($site,404);
                $v['governorate']=$site->governorate;$v['district']=$site->district;$v['locality']=$site->locality;
            }
            if(DB::table('coverage_plans')->where('project_id',$v['project_id'])->where('governorate',$v['governorate'])->where('district',$v['district'])->whereRaw("coalesce(locality,'') = ?",[$v['locality']??''])->whereRaw('coalesce(site_id,0) = ?',[$v['site_id']??0])->where('target_group',$v['target_group'])->where('modality',$v['modality'])->where('starts_on',$v['starts_on'])->where('ends_on',$v['ends_on'])->exists()) throw ValidationException::withMessages(['project_id'=>'هذه الخطة مسجلة مسبقًا.']);
            $id=DB::table('coverage_plans')->insertGetId($v+['created_by'=>$request->user()->id]);
            Audit::record($request->user()->id,'coverage.plan.create','coverage_plan',$id);
        });
        return back()->with('success','تم تسجيل خطة التغطية. راجع التنبيهات الجغرافية قبل التنسيق؛ لا تحظر استفادة الأسر تلقائيًا.');
    }
}
