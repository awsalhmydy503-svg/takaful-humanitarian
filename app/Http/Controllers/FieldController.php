<?php
namespace App\Http\Controllers;

use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FieldController
{
    public function index(Request $request)
    {
        $filters=$request->validate(['governorate'=>'nullable|string|max:100','district'=>'nullable|string|max:100','sector_id'=>'nullable|exists:sectors,id','scope'=>'nullable|in:site,area']);
        $sites=DB::table('field_sites')->orderBy('governorate')->orderBy('district')->orderBy('name')->get();
        $sectors=DB::table('sectors')->orderBy('id')->get();
        $assessments=DB::table('field_assessments as a')->join('sectors as s','s.id','=','a.sector_id')->leftJoin('field_sites as f','f.id','=','a.site_id')
            ->select('a.id','a.governorate','a.district','a.locality','a.assessed_on','a.estimated_households','a.estimated_persons','a.estimated_households_with_need','a.priority','a.source_kind','s.name as sector','f.name as site')
            ->when($filters['governorate']??null,fn($q,$v)=>$q->where('a.governorate',$v))
            ->when($filters['district']??null,fn($q,$v)=>$q->where('a.district',$v))
            ->when($filters['sector_id']??null,fn($q,$v)=>$q->where('a.sector_id',$v))
            ->when(($filters['scope']??null)==='site',fn($q)=>$q->whereNotNull('a.site_id'))
            ->when(($filters['scope']??null)==='area',fn($q)=>$q->whereNull('a.site_id'))
            ->orderByDesc('a.assessed_on')->orderByDesc('a.id')->paginate(30)->withQueryString();
        return view('field-assessments',compact('sites','sectors','assessments'));
    }

    public function show(Request $request,int $id)
    {
        $assessment=DB::table('field_assessments as a')->join('sectors as s','s.id','=','a.sector_id')->leftJoin('field_sites as f','f.id','=','a.site_id')->select('a.*','s.name as sector','f.name as site')->where('a.id',$id)->first();
        abort_unless($assessment,404);
        $notes=$assessment->notes_ciphertext?Crypt::decryptString($assessment->notes_ciphertext):null;
        Audit::record($request->user()->id,'field.assessment.view','field_assessment',$id);
        return view('field-detail',compact('assessment','notes'));
    }

    public function createSite(Request $request)
    {
        $v=$request->validate([
            'name'=>'required|string|max:180','governorate'=>'required|string|max:100','district'=>'required|string|max:100','locality'=>'nullable|string|max:180',
            'site_type'=>'required|in:formal,informal,collective,dispersed','estimated_households'=>'nullable|integer|min:0|max:1000000','estimated_persons'=>'nullable|integer|min:0|max:10000000','counted_on'=>'required|date|before_or_equal:today',
        ]);
        DB::transaction(function()use($request,$v){
            if(DB::table('field_sites')->where('governorate',$v['governorate'])->where('district',$v['district'])->where('name',$v['name'])->exists()) throw ValidationException::withMessages(['name'=>'الموقع مسجل مسبقًا في هذه المديرية.']);
            $id=DB::table('field_sites')->insertGetId($v+['code'=>'SITE-'.Str::upper(Str::random(10)),'created_by'=>$request->user()->id]);
            Audit::record($request->user()->id,'field.site.create','site',$id);
        });
        return back()->with('success','تم تسجيل موقع النزوح.');
    }

    public function assess(Request $request)
    {
        $v=$request->validate([
            'site_id'=>'nullable|exists:field_sites,id','governorate'=>'required_without:site_id|nullable|string|max:100','district'=>'required_without:site_id|nullable|string|max:100','locality'=>'nullable|string|max:180',
            'sector_id'=>'required|exists:sectors,id','assessed_on'=>'required|date|before_or_equal:today','source_kind'=>'required|in:observation,key_informant,survey,other',
            'estimated_households'=>'nullable|integer|min:0|max:1000000','estimated_persons'=>'nullable|integer|min:0|max:10000000',
            'estimated_households_with_need'=>'nullable|integer|min:0|max:1000000','priority'=>'required|integer|between:1,4','notes'=>'nullable|string|max:2500',
        ]);
        if(isset($v['estimated_households_with_need'],$v['estimated_households']) && $v['estimated_households_with_need']>$v['estimated_households']) throw ValidationException::withMessages(['estimated_households_with_need'=>'لا يمكن أن تتجاوز الأسر ذات الاحتياج إجمالي الأسر المقدّر.']);
        DB::transaction(function()use($request,$v) {
            if(!empty($v['site_id'])){
                $site=DB::table('field_sites')->find($v['site_id']);
                abort_unless($site,404);
                $v['governorate']=$site->governorate;$v['district']=$site->district;$v['locality']=$site->locality;
            }
            $v['notes_ciphertext']=filled($v['notes']??null)?Crypt::encryptString($v['notes']):null;
            unset($v['notes']);
            $id=DB::table('field_assessments')->insertGetId($v+['recorded_by'=>$request->user()->id]);
            Audit::record($request->user()->id,'field.assessment.create','field_assessment',$id);
        });
        return back()->with('success','تم تسجيل التقييم القطاعي الميداني.');
    }

    public function fsl(Request $request,int $id)
    {
        $v=$request->validate([
            'assessed_on'=>'required|date|before_or_equal:today','income_disrupted'=>'nullable|boolean',
            'days_without_food_30d'=>'nullable|integer|between:0,30','difficulty_accessing_market'=>'nullable|boolean','food_available_days'=>'nullable|integer|between:0,365',
            'prior_food_aid_6m'=>'nullable|boolean','prior_aid_org'=>'nullable|string|max:180','notes'=>'nullable|string|max:2000',
        ]);
        DB::transaction(function()use($request,$id,$v) {
            $h=DB::table('households')->where('id',$id)->lockForUpdate()->first();abort_unless($h&&$h->verification_status!=='archived',404);
            foreach(['prior_aid_org','notes'] as $f) {
                $v[$f.'_ciphertext']=filled($v[$f]??null)?Crypt::encryptString($v[$f]):null;
                unset($v[$f]);
            }
            $assessment=DB::table('household_fsl_assessments')->insertGetId($v+['household_id'=>$id,'recorded_by'=>$request->user()->id]);
            Audit::record($request->user()->id,'household.fsl.assess','fsl_assessment',$assessment);
        });
        return back()->with('success','تم حفظ تقييم الأمن الغذائي والمعيشة؛ لم تُعدّل الأهلية تلقائيًا.');
    }
}
