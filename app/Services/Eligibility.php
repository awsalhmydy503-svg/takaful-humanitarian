<?php
namespace App\Services;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
class Eligibility {
 public static function today(): CarbonImmutable { return CarbonImmutable::today('Asia/Aden'); }
 public static function status(int $household, ?int $person, int $type, ?string $date=null): array {
  $day=$date ?: self::today()->toDateString();
  $event=DB::table('assistance_events as a')->join('projects as p','p.id','=','a.project_id')
     ->join('organizations as o','o.id','=','p.organization_id')
     ->where('a.household_id',$household)->when($person,fn($q)=>$q->where('a.person_id',$person),fn($q)=>$q->whereNull('a.person_id'))
     ->where('a.intervention_type_id',$type)->whereIn('a.status',['reserved','delivered'])
     ->where('a.effective_from','<=',$day)->where('a.eligible_on','>',$day)
     ->first(['a.status','a.eligible_on','a.delivered_on','o.name as organization']);
  return $event ? ['state'=>$event->status,'until'=>$event->eligible_on,'organization'=>$event->organization,'delivered_on'=>$event->delivered_on] : ['state'=>'eligible','until'=>null,'organization'=>null,'delivered_on'=>null];
 }
 public function reserve(int $projectId,int $householdId,?int $personId,int $actor): int {
  try { return DB::transaction(function() use($projectId,$householdId,$personId,$actor){
   $now=self::today(); $day=$now->toDateString();
   $project=DB::table('projects')->where('id',$projectId)->lockForUpdate()->first();
   $this->require($project && $project->status==='active' && $project->starts_on <= $day && $project->ends_on >= $day,'project_id','المشروع غير متاح في التاريخ الحالي.');
   $type=DB::table('intervention_types')->where('id',$project->intervention_type_id)->first();
   $this->require((bool)$type->active,'project_id','سياسة التدخل غير معتمدة.');
   $this->require(DB::table('organizations')->where('id',$project->organization_id)->where('active',true)->exists(),'project_id','الجهة غير نشطة.');
   $house=DB::table('households')->where('id',$householdId)->lockForUpdate()->first();
   $this->require($house && $house->verification_status==='verified','household_id','يلزم التحقق من بيانات الأسرة قبل الإحالة.');
   $this->require(($type->scope==='person') === ($personId!==null),'person_id','حدد مستوى الاستهداف الصحيح.');
   if($personId!==null) $this->require(DB::table('persons')->where('id',$personId)->where('household_id',$householdId)->exists(),'person_id','الفرد غير مرتبط بالأسرة.');
   $this->require(DB::table('needs')->where('household_id',$householdId)->where('sector_id',$project->sector_id)->where('status','open')->when($personId,fn($q)=>$q->where('person_id',$personId),fn($q)=>$q->whereNull('person_id'))->exists(),'household_id','لا يوجد احتياج مفتوح مطابق لهذا التدخل.');
   DB::table('assistance_events')->where('project_id',$projectId)->where('status','reserved')->where('eligible_on','<=',$day)->update(['status'=>'expired','updated_at'=>now()]);
   $this->require(DB::table('assistance_events')->where('project_id',$projectId)->whereIn('status',['reserved','delivered'])->count() < $project->capacity,'project_id','اكتملت سعة المشروع.');
   $elig=self::status($householdId,$personId,$type->id,$day);
   $this->require($elig['state']==='eligible','household_id','يوجد تدخل مطابق من '.$elig['organization'].' حتى '.$elig['until'].'؛ يمكن طلب مراجعة.');
   $until=$now->addDays($type->reservation_days)->min(CarbonImmutable::parse($project->ends_on)->addDay())->toDateString();
   $id=DB::table('assistance_events')->insertGetId(['project_id'=>$projectId,'intervention_type_id'=>$type->id,'household_id'=>$householdId,'person_id'=>$personId,'scope'=>$type->scope,'status'=>'reserved','effective_from'=>$day,'eligible_on'=>$until,'policy_months'=>$type->cooldown_months,'policy_days'=>$type->cooldown_days,'recorded_by'=>$actor]);
   Audit::record($actor,'referral.reserve','assistance',$id); return $id;
  },3); } catch(QueryException $e) { if($e->getCode()==='23P01') throw ValidationException::withMessages(['household_id'=>'توجد عملية استهداف متداخلة؛ حدث القائمة.']); throw $e; }
 }
 public function deliver(int $eventId,int $actor,?int $organization): void {
  try { DB::transaction(function() use($eventId,$actor,$organization){
   $event=DB::table('assistance_events as a')->join('projects as p','p.id','=','a.project_id')->where('a.id',$eventId)->first(['a.*','p.organization_id','p.ends_on']);
   abort_unless($event && ($organization===null || (int)$event->organization_id===$organization),404);
   $project=DB::table('projects')->where('id',$event->project_id)->lockForUpdate()->first();
   $house=DB::table('households')->where('id',$event->household_id)->lockForUpdate()->first();
   $this->require($project->status==='active' && $project->ends_on>=self::today()->toDateString() && $house->verification_status==='verified','event','المشروع أو اعتماد الأسرة يحتاج إلى مراجعة.');
   $this->require(DB::table('organizations')->where('id',$project->organization_id)->where('active',true)->exists(),'event','الجهة غير نشطة.');
   $event=DB::table('assistance_events')->where('id',$eventId)->lockForUpdate()->first();
   $now=self::today(); $day=$now->toDateString();
   $this->require($event->status==='reserved' && $event->eligible_on > $day && $event->effective_from <= $day,'event','الإحالة منتهية أو سبق تنفيذها.');
   $until=$now->addMonthsNoOverflow($event->policy_months)->addDays($event->policy_days)->toDateString();
   DB::table('assistance_events')->where('id',$eventId)->update(['status'=>'delivered','effective_from'=>$day,'delivered_on'=>$day,'eligible_on'=>$until,'ref_no'=>'TKF-'.str_pad((string)$eventId,10,'0',STR_PAD_LEFT),'finalized_by'=>$actor,'updated_at'=>now()]);
   Audit::record($actor,'assistance.deliver','assistance',$eventId);
  },3); } catch(QueryException $e) {if($e->getCode()==='23P01') throw ValidationException::withMessages(['event'=>'توجد فترة استهداف متداخلة؛ راجع المشرف.']); throw $e;}
 }
 public function cancel(int $eventId,int $actor,string $reason): void {
  DB::transaction(function() use($eventId,$actor,$reason){
   $event=DB::table('assistance_events')->where('id',$eventId)->lockForUpdate()->first();
   $this->require($event && $event->status==='reserved','event','يمكن إلغاء الإحالة المحجوزة فقط.');
   DB::table('assistance_events')->where('id',$eventId)->update(['status'=>'cancelled','cancellation_reason'=>$reason,'finalized_by'=>$actor,'updated_at'=>now()]);
   Audit::record($actor,'referral.cancel','assistance',$eventId);
  });
 }
 private function require(bool $condition,string $key,string $msg): void { if(!$condition) throw ValidationException::withMessages([$key=>$msg]); }
}
