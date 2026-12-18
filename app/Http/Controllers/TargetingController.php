<?php
namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\Eligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TargetingController
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'project_id' => 'nullable|integer|exists:projects,id',
            'governorate' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'priority' => 'nullable|integer|between:1,4',
            'state' => 'nullable|in:available,reserved,delivered,review',
        ]);
        $day = Eligibility::today()->toDateString();
        $projects = DB::table('projects as p')
            ->join('organizations as o','o.id','=','p.organization_id')
            ->join('intervention_types as t','t.id','=','p.intervention_type_id')
            ->where('p.status','active')->where('o.active',true)->where('t.active',true)
            ->whereDate('p.starts_on','<=',$day)->whereDate('p.ends_on','>=',$day)
            ->select('p.*','o.name as organization','t.name as intervention','t.scope')
            ->orderBy('o.name')->orderBy('p.name')->get();
        $project = $projects->firstWhere('id', $filters['project_id'] ?? null);
        $rows = null;
        $remaining = null;
        if ($project) {
            $person = $project->scope === 'person';
            $current = DB::table('assistance_events as a')
                ->join('projects as ap','ap.id','=','a.project_id')
                ->join('organizations as ao','ao.id','=','ap.organization_id')
                ->where('a.intervention_type_id',$project->intervention_type_id)
                ->whereIn('a.status',['reserved','delivered'])
                ->whereDate('a.effective_from','<=',$day)->whereDate('a.eligible_on','>',$day)
                ->select('a.household_id','a.person_id','a.status','a.effective_from','a.eligible_on','ao.name as organization');
            $last = DB::table('assistance_events as a')
                ->join('projects as ap','ap.id','=','a.project_id')
                ->join('organizations as ao','ao.id','=','ap.organization_id')
                ->where('a.intervention_type_id',$project->intervention_type_id)
                ->where('a.status','delivered')->whereDate('a.delivered_on','<=',$day)
                ->selectRaw('DISTINCT ON (a.household_id, a.person_id) a.household_id, a.person_id, a.delivered_on, a.eligible_on, ao.name as organization')
                ->orderBy('a.household_id')->orderBy('a.person_id')->orderByDesc('a.delivered_on')->orderByDesc('a.id');
            $state = "CASE WHEN h.verification_status <> 'verified' THEN 'review' WHEN c.status IS NOT NULL THEN c.status ELSE 'available' END";
            $query = DB::table('needs as n')->join('households as h','h.id','=','n.household_id')
                ->leftJoin('persons as person','person.id','=','n.person_id')
                ->leftJoinSub($current,'c',function($join) use ($person) {
                    $join->on('c.household_id','=','h.id');
                    if($person) $join->on('c.person_id','=','n.person_id');
                    else $join->whereNull('c.person_id');
                })
                ->leftJoinSub($last,'l',function($join) use ($person) {
                    $join->on('l.household_id','=','h.id');
                    if($person) $join->on('l.person_id','=','n.person_id');
                    else $join->whereNull('l.person_id');
                })
                ->where('n.sector_id',$project->sector_id)->where('n.status','open')
                ->where('h.verification_status','<>','archived')
                ->when($person,fn($q)=>$q->whereNotNull('n.person_id'),fn($q)=>$q->whereNull('n.person_id'))
                ->when($filters['governorate']??null,fn($q,$v)=>$q->where('h.current_governorate',$v))
                ->when($filters['district']??null,fn($q,$v)=>$q->where('h.current_district',$v))
                ->when($filters['priority']??null,fn($q,$v)=>$q->where('n.priority',$v))
                ->when($filters['state']??null,fn($q,$v)=>$q->whereRaw("($state) = ?",[$v]))
                ->select('h.id as household_id','h.code as household_code','h.current_governorate','h.current_district','person.id as person_id','person.code as person_code','n.priority','n.assessed_on','c.status as current_status','c.organization as current_organization','c.effective_from','c.eligible_on','l.organization as previous_organization','l.delivered_on as previous_delivery','l.eligible_on as previous_eligibility')
                ->selectRaw("$state as state");
            $rows = $query->orderByDesc('n.priority')->orderBy('n.assessed_on')->orderBy('n.id')->paginate(40)->withQueryString();
            $used = DB::table('assistance_events')->where('project_id',$project->id)
                ->where(fn($q)=>$q->where('status','delivered')->orWhere(fn($a)=>$a->where('status','reserved')->where('eligible_on','>',$day)))->count();
            $remaining = max(0,$project->capacity-$used);
            Audit::record($request->user()->id,'targeting.view','project',$project->id);
        }
        return view('targeting',compact('projects','project','rows','remaining','day'));
    }

    public function reserve(Request $request, Eligibility $service)
    {
        $data = $request->validate([
            'project_id'=>'required|integer|exists:projects,id',
            'recipients'=>'required|array|min:1|max:100',
            'recipients.*'=>'required|integer|distinct|min:1',
        ]);
        $project=DB::table('projects as p')->join('intervention_types as t','t.id','=','p.intervention_type_id')
            ->where('p.id',$data['project_id'])->first(['p.id','t.scope']);
        abort_unless($project,404);
        $ok=0; $rejected=[];
        foreach ($data['recipients'] as $id) {
            try {
                $personId=null; $householdId=(int)$id;
                if ($project->scope==='person') {
                    $person=DB::table('persons')->where('id',$id)->first(['id','household_id']);
                    if (!$person) throw ValidationException::withMessages(['recipients'=>'الفرد غير موجود.']);
                    $personId=(int)$person->id; $householdId=(int)$person->household_id;
                }
                $service->reserve((int)$project->id,$householdId,$personId,$request->user()->id);
                $ok++;
            } catch (ValidationException $e) {
                $rejected[]='السجل #'.$id.': '.implode(' ',collect($e->errors())->flatten()->all());
            }
        }
        return back()->with('success','تم حجز '.$ok.' إحالة، وتعذر حجز '.count($rejected).' سجل.')->with('rejected',$rejected);
    }
}
