<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\Audit;
use App\Services\Eligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
class CoordinationController {
 public function settings(Request $r){
  $sectors=DB::table('sectors')->get();
  $orgs=DB::table('organizations')->orderBy('name')->get();
  $orgSectors=DB::table('organization_sectors as os')->join('sectors as s','s.id','=','os.sector_id')->select('os.organization_id','s.name')->get()->groupBy('organization_id');
  $types=DB::table('intervention_types as t')->join('sectors as s','s.id','=','t.sector_id')->select('t.*','s.name as sector')->orderBy('s.id')->get();
  $projects=DB::table('projects as p')->join('organizations as o','o.id','=','p.organization_id')->join('intervention_types as t','t.id','=','p.intervention_type_id')->select('p.*','o.name as organization','t.name as intervention')->latest('p.id')->get();
  $users=$r->user()->role==='admin'?DB::table('users')->select('id','name','email','role','active')->orderBy('id')->get():collect();
  return view('settings',compact('sectors','orgs','orgSectors','types','projects','users'));
 }
 public function organization(Request $r){
  $v=$r->validate(['name'=>'required|string|max:180|unique:organizations,name','kind'=>'required|in:government,ngo,association,international','license_no'=>'nullable|string|max:100','contact'=>'nullable|string|max:150','sectors'=>'required|array|min:1','sectors.*'=>'required|distinct|exists:sectors,id']);
  DB::transaction(function()use($r,$v){
   $id=DB::table('organizations')->insertGetId(collect($v)->except('sectors')->all());
   foreach($v['sectors'] as $sector)DB::table('organization_sectors')->insert(['organization_id'=>$id,'sector_id'=>$sector]);
   Audit::record($r->user()->id,'organization.create','organization',$id);
  });return back()->with('success','تم تسجيل الجهة وتخصصاتها.');
 }
 public function policy(Request $r,int $id){
  $v=$r->validate(['cooldown_months'=>'required|integer|between:0,24','cooldown_days'=>'required|integer|between:0,365','reservation_days'=>'required|integer|between:1,90','active'=>'required|boolean']);
  if(!$v['cooldown_months']&&!$v['cooldown_days'])throw ValidationException::withMessages(['cooldown_days'=>'حدد فترة أهلية موجبة.']);
  DB::transaction(function()use($r,$id,$v){
   abort_unless(DB::table('intervention_types')->where('id',$id)->exists(),404);
   DB::table('intervention_types')->where('id',$id)->update($v+['approved_by'=>$r->user()->id,'approved_at'=>now()]);
   Audit::record($r->user()->id,'policy.approve','intervention_type',$id,['months'=>$v['cooldown_months'],'days'=>$v['cooldown_days'],'active'=>(bool)$v['active']]);
  });return back()->with('success','تم حفظ السياسة؛ الإحالات السابقة تحتفظ بالفترة التي اعتمدت عند تسجيلها.');
 }
 public function createType(Request $r){
  $v=$r->validate(['sector_id'=>'required|exists:sectors,id','code'=>'required|alpha_dash:ascii|max:30|unique:intervention_types,code','name'=>'required|string|max:120','scope'=>'required|in:household,person','cooldown_months'=>'required|integer|between:0,24','cooldown_days'=>'required|integer|between:0,365','reservation_days'=>'required|integer|between:1,90']);
  if(!$v['cooldown_months']&&!$v['cooldown_days'])throw ValidationException::withMessages(['cooldown_days'=>'حدد فترة أهلية موجبة.']);
  DB::transaction(function()use($r,$v){$id=DB::table('intervention_types')->insertGetId($v);Audit::record($r->user()->id,'policy.create','intervention_type',$id);});
  return back()->with('success','تم إنشاء نوع التدخل بانتظار اعتماد السياسة.');
 }
 public function project(Request $r){
  $v=$r->validate(['organization_id'=>'required|exists:organizations,id','intervention_type_id'=>'required|exists:intervention_types,id','name'=>'required|string|max:180','starts_on'=>'required|date','ends_on'=>'required|date|after_or_equal:starts_on','capacity'=>'required|integer|between:1,1000000']);
  DB::transaction(function()use($r,$v){
   $type=DB::table('intervention_types')->find($v['intervention_type_id']);
   if(!$type->active||!DB::table('organization_sectors')->where('organization_id',$v['organization_id'])->where('sector_id',$type->sector_id)->exists())throw ValidationException::withMessages(['intervention_type_id'=>'يجب اعتماد السياسة وأن يطابق القطاع اختصاص الجهة.']);
   $id=DB::table('projects')->insertGetId($v+['sector_id'=>$type->sector_id,'created_by'=>$r->user()->id]);Audit::record($r->user()->id,'project.create','project',$id);
  });return back()->with('success','تم إنشاء المشروع.');
 }
 public function user(Request $r){
  $v=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:255','password'=>'required|string|min:12|max:72','role'=>'required|in:admin,coordinator,registrar,reviewer,partner','organization_id'=>'nullable|exists:organizations,id']);
  $v['email']=strtolower($v['email']);
  if(DB::table('users')->where('email',$v['email'])->exists())throw ValidationException::withMessages(['email'=>'البريد مستخدم.']);
  if(($v['role']==='partner')!==!empty($v['organization_id']))throw ValidationException::withMessages(['organization_id'=>'حدد الجهة فقط لحساب المؤسسة الشريكة.']);
  DB::transaction(function()use($r,$v){$v['password']=Hash::make($v['password']);$u=User::create($v+['active'=>true]);Audit::record($r->user()->id,'user.create','user',$u->id,['role'=>$u->role]);});
  return back()->with('success','تم إنشاء الحساب.');
 }
 public function toggleUser(Request $r,int $id){
  abort_if($id===$r->user()->id,422);
  DB::transaction(function()use($r,$id){$u=DB::table('users')->where('id',$id)->lockForUpdate()->first();abort_unless($u,404);DB::table('users')->where('id',$id)->update(['active'=>!$u->active,'updated_at'=>now()]);DB::table('sessions')->where('user_id',$id)->delete();Audit::record($r->user()->id,'user.toggle','user',$id);});
  return back()->with('success','تم تغيير حالة الحساب وإلغاء جلساته.');
 }
 public function referrals(Request $r){
  $filter=$r->validate(['status'=>'nullable|in:reserved,delivered,cancelled,expired','organization_id'=>'nullable|exists:organizations,id']);
  $partner=$r->user()->role==='partner';
  $events=DB::table('assistance_events as a')->join('projects as p','p.id','=','a.project_id')->join('organizations as o','o.id','=','p.organization_id')->join('intervention_types as t','t.id','=','a.intervention_type_id')->join('households as h','h.id','=','a.household_id')->leftJoin('persons as person','person.id','=','a.person_id')
   ->when($partner,fn($q)=>$q->where('p.organization_id',$r->user()->organization_id))
   ->when(!$partner&&($filter['organization_id']??null),fn($q)=>$q->where('p.organization_id',$filter['organization_id']))
   ->when($filter['status']??null,fn($q,$s)=>$q->where('a.status',$s))
   ->select('a.*','o.name as organization','t.name as intervention','h.code as household_code','person.code as person_code','h.current_district','p.name as project')->latest('a.id')->paginate(35)->withQueryString();
  $orgs=$partner?collect():DB::table('organizations')->orderBy('name')->get(); $today=Eligibility::today()->toDateString();
  return view('referrals',compact('events','partner','orgs','today'));
 }
 public function reserve(Request $r,Eligibility $service){
  $v=$r->validate(['project_id'=>'required|exists:projects,id','household_id'=>'required|exists:households,id','person_id'=>'nullable|integer']);
  $service->reserve($v['project_id'],$v['household_id'],$v['person_id']??null,$r->user()->id);
  return back()->with('success','تم حجز الإحالة بنجاح.');
 }
 public function bulk(Request $r,Eligibility $service){
  $v=$r->validate(['project_id'=>'required|exists:projects,id','households'=>'required|array|max:100','households.*'=>'required|distinct|exists:households,id']);
  $ok=0;$rejected=[];
  foreach($v['households'] as $id){
   try{$service->reserve($v['project_id'],$id,null,$r->user()->id);$ok++;}
   catch(ValidationException $e){$rejected[]='الأسرة #'.$id.': '.$e->getMessage();}
  }
  return redirect()->route('referrals.index')->with('success','تمت إحالة '.$ok.' أسرة؛ تعذر '.count($rejected).' أسرة.')->with('rejected',$rejected);
 }
 public function deliver(Request $r,int $id,Eligibility $service){
  $service->deliver($id,$r->user()->id,$r->user()->role==='partner'?(int)$r->user()->organization_id:null);
  return back()->with('success','تم توثيق الاستفادة وتحديد تاريخ إعادة الأهلية.');
 }
 public function cancel(Request $r,int $id,Eligibility $service){
  $v=$r->validate(['reason'=>'required|string|max:200']);$service->cancel($id,$r->user()->id,$v['reason']);return back()->with('success','تم إلغاء الحجز.');
 }
 public function governance(){
  $logs=DB::table('audit_logs as a')->join('users as u','u.id','=','a.actor_id')->select('a.*','u.name as actor')->latest('a.id')->paginate(30);
  $reviews=DB::table('review_requests as r')->join('households as h','h.id','=','r.household_id')->select('r.*','h.code')->where('r.status','open')->latest('r.id')->get();
  foreach($reviews as $review)$review->reason=Crypt::decryptString($review->reason_ciphertext);
  return view('governance',compact('logs','reviews'));
 }
 public function resolve(Request $r,int $id){
  $v=$r->validate(['resolution'=>'required|string|min:5|max:2000']);
  DB::transaction(function()use($r,$id,$v){$record=DB::table('review_requests')->where('id',$id)->lockForUpdate()->first();abort_unless($record&&$record->status==='open',404);DB::table('review_requests')->where('id',$id)->update(['status'=>'resolved','resolved_by'=>$r->user()->id,'resolved_at'=>now(),'resolution_ciphertext'=>Crypt::encryptString($v['resolution'])]);Audit::record($r->user()->id,'review.resolve','review',$id);});
  return back()->with('success','تم توثيق نتيجة المراجعة؛ لا يتم تجاوز منع التداخل تلقائيًا.');
 }
}
