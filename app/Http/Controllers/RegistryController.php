<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\Audit;
use App\Services\Eligibility;
class RegistryController {
 public function dashboard(Request $r){
  $user=$r->user(); $partner=$user->role==='partner';
  $events=DB::table('assistance_events as a')->join('projects as p','p.id','=','a.project_id');
  if($partner)$events->where('p.organization_id',$user->organization_id);
  $today=Eligibility::today()->toDateString();
  $counts=[
   'households'=>$partner?null:DB::table('households')->count(),
   'persons'=>$partner?null:DB::table('persons')->count(),
   'needs'=>$partner?null:DB::table('needs')->where('status','open')->count(),
   'organizations'=>$partner?null:DB::table('organizations')->where('active',true)->count(),
   'reserved'=>(clone $events)->where('a.status','reserved')->where('a.eligible_on','>',$today)->count(),
   'delivered'=>(clone $events)->where('a.status','delivered')->count(),
  ];
  $sectors=$partner?collect():DB::table('sectors as s')->leftJoin('needs as n',function($j){$j->on('n.sector_id','=','s.id')->where('n.status','open');})->groupBy('s.id','s.name')->orderByDesc(DB::raw('count(n.id)'))->select('s.name',DB::raw('count(n.id) as total'))->get();
  return view('dashboard',compact('counts','sectors','partner'));
 }
 public function index(Request $r){
   $data=$r->validate(['governorate'=>'nullable|string|max:100','district'=>'nullable|string|max:100','q'=>'nullable|string|max:100','sector'=>'nullable|exists:sectors,id','priority'=>'nullable|integer|between:1,4','verified'=>'nullable|in:pending,verified,review,archived']);
   $houses=DB::table('households as h')
    ->select('h.*')->selectSub(DB::table('persons')->selectRaw('count(*)')->whereColumn('household_id','h.id'),'members')
    ->when($data['q']??null,fn($q,$s)=>$q->where(fn($a)=>$a->where('h.code','ilike','%'.$s.'%')->orWhere('h.head_name','ilike','%'.$s.'%')))
    ->when($data['governorate']??null,fn($q,$s)=>$q->where('h.current_governorate',$s))
    ->when($data['district']??null,fn($q,$s)=>$q->where('h.current_district',$s))
    ->when($data['verified']??null,fn($q,$s)=>$q->where('h.verification_status',$s))
    ->when(($data['sector']??null)||($data['priority']??null),fn($q)=>$q->whereExists(fn($n)=>$n->selectRaw('1')->from('needs')->whereColumn('household_id','h.id')->where('status','open')->when($data['sector']??null,fn($n,$s)=>$n->where('sector_id',$s))->when($data['priority']??null,fn($n,$s)=>$n->where('priority',$s))))
    ->latest('h.id')->paginate(25)->withQueryString();
   $sectors=DB::table('sectors')->orderBy('id')->get();
   $projects=DB::table('projects as p')->join('intervention_types as t','t.id','=','p.intervention_type_id')->join('organizations as o','o.id','=','p.organization_id')->where('p.status','active')->where('t.scope','household')->where('t.active',true)->select('p.id','p.name','o.name as organization')->get();
   return view('households',compact('houses','sectors','projects'));
 }
 public function create(){return view('household-form');}
 public function store(Request $r){
   $v=$r->validate([
    'head_name'=>'required|string|max:180','phone'=>'nullable|string|max:30','origin_governorate'=>'required|string|max:100','origin_district'=>'required|string|max:100',
    'current_governorate'=>'required|string|max:100','current_district'=>'required|string|max:100','current_locality'=>'nullable|string|max:180',
    'shelter'=>'required|in:camp,rent,host,own,temporary,other','displacement_status'=>'required|in:displaced,returned,relocated,host,other',
    'income_band'=>'required|in:none,low,medium,unknown','departure_on'=>'nullable|date|before_or_equal:today','arrival_on'=>'nullable|date|after_or_equal:departure_on|before_or_equal:today',
    'sex'=>'required|in:male,female,unknown','birth_date'=>'nullable|date|before_or_equal:today','identity'=>'nullable|string|max:80','spouse_name'=>'required_with:spouse_identity|nullable|string|max:180','spouse_identity'=>'nullable|string|max:80',
   ]);
   if(!empty($v['arrival_on'])&&empty($v['departure_on']))throw ValidationException::withMessages(['departure_on'=>'حدد تاريخ المغادرة.']);
   $id=DB::transaction(function() use($r,$v){
    $identity=$this->identity($v['identity']??null);
    $this->ensureIdentityUnique($identity['hash']);
    $spouseIdentity=$this->identity($v['spouse_identity']??null);
    $this->ensureIdentityUnique($spouseIdentity['hash']);
    if($spouseIdentity['hash'] && $spouseIdentity['hash']===$identity['hash'])throw ValidationException::withMessages(['spouse_identity'=>'رقما الوثيقتين متطابقان؛ تحقق من البيانات.']);
    $house=DB::table('households')->insertGetId([
      'code'=>'HH-'.Str::upper(Str::random(12)),'head_name'=>$v['head_name'],'phone_ciphertext'=>$this->encrypt($v['phone']??null),
      'origin_governorate'=>$v['origin_governorate'],'origin_district'=>$v['origin_district'],'current_governorate'=>$v['current_governorate'],'current_district'=>$v['current_district'],
      'current_locality'=>$v['current_locality']??null,'shelter'=>$v['shelter'],'displacement_status'=>$v['displacement_status'],'income_band'=>$v['income_band'],'created_by'=>$r->user()->id
    ]);
    DB::table('persons')->insert(['household_id'=>$house,'code'=>'P-'.Str::upper(Str::random(12)),'full_name'=>$v['head_name'],'sex'=>$v['sex'],'birth_date'=>$v['birth_date']??null,'relation'=>'head','identity_hash'=>$identity['hash'],'identity_last4'=>$identity['last4']]);
    if(filled($v['spouse_name']??null)) DB::table('persons')->insert(['household_id'=>$house,'code'=>'P-'.Str::upper(Str::random(12)),'full_name'=>$v['spouse_name'],'sex'=>'unknown','relation'=>'spouse','identity_hash'=>$spouseIdentity['hash'],'identity_last4'=>$spouseIdentity['last4']]);
    if(!empty($v['departure_on']))DB::table('displacement_movements')->insert([
     'household_id'=>$house,'from_governorate'=>$v['origin_governorate'],'from_district'=>$v['origin_district'],'to_governorate'=>$v['current_governorate'],'to_district'=>$v['current_district'],'to_locality'=>$v['current_locality']??null,
     'departure_on'=>$v['departure_on'],'arrival_on'=>$v['arrival_on']??null,'movement_kind'=>match($v['displacement_status']){'returned'=>'return','relocated'=>'relocation',default=>'displacement'},'recorded_by'=>$r->user()->id
    ]);
    Audit::record($r->user()->id,'household.create','household',$house);return $house;
   });
   return redirect()->route('households.show',$id)->with('success','تم تسجيل الأسرة وتنتظر التحقق.');
 }
 public function show(Request $r,int $id){
  $house=DB::table('households')->find($id); abort_unless($house,404);
  $persons=DB::table('persons')->where('household_id',$id)->orderBy('id')->get();
  $moves=DB::table('displacement_movements')->where('household_id',$id)->orderByDesc('departure_on')->get();
  $needs=DB::table('needs as n')->join('sectors as s','s.id','=','n.sector_id')->leftJoin('persons as person','person.id','=','n.person_id')->where('n.household_id',$id)->select('n.*','s.name as sector','person.full_name as person_name')->latest('n.id')->get();
  $history=DB::table('assistance_events as a')->join('projects as p','p.id','=','a.project_id')->join('organizations as o','o.id','=','p.organization_id')->join('intervention_types as t','t.id','=','a.intervention_type_id')->where('a.household_id',$id)->select('a.*','o.name as organization','t.name as intervention')->latest('a.id')->get();
  $sectors=DB::table('sectors')->get(); $today=Eligibility::today()->toDateString();
  $projects=DB::table('projects as p')->join('organizations as o','o.id','=','p.organization_id')->join('intervention_types as t','t.id','=','p.intervention_type_id')->where('p.status','active')->where('t.active',true)->where('p.starts_on','<=',$today)->where('p.ends_on','>=',$today)->select('p.id','p.name','o.name as organization','t.scope','t.id as type_id')->get();
  $eligibilities=[];
  foreach($projects->unique('type_id') as $p){
    if($p->scope==='household')$eligibilities[]=['project'=>$p,'person'=>null,'status'=>Eligibility::status($id,null,$p->type_id)];
    else foreach($persons as $person)$eligibilities[]=['project'=>$p,'person'=>$person,'status'=>Eligibility::status($id,$person->id,$p->type_id)];
  }
  $fsl=DB::table('household_fsl_assessments')->where('household_id',$id)->orderByDesc('assessed_on')->orderByDesc('id')->limit(20)->get();
  foreach($fsl as $a) {
     $a->prior_aid_org=$a->prior_aid_org_ciphertext?Crypt::decryptString($a->prior_aid_org_ciphertext):null;
  }
  $phone=$house->phone_ciphertext?Crypt::decryptString($house->phone_ciphertext):null;
  Audit::record($r->user()->id,'household.view','household',$id);
  return view('household-detail',compact('house','persons','moves','needs','history','sectors','projects','eligibilities','phone','today','fsl'));
 }
 public function addPerson(Request $r,int $id){
  $v=$r->validate(['full_name'=>'required|string|max:180','sex'=>'required|in:male,female,unknown','birth_date'=>'nullable|date|before_or_equal:today','relation'=>'required|in:spouse,child,parent,relative,other','identity'=>'nullable|string|max:80','education_status'=>'required|in:enrolled,out_of_school,graduated,not_applicable,unknown','orphan'=>'nullable|boolean','disability'=>'nullable|boolean','chronic_condition'=>'nullable|boolean','disability_detail'=>'nullable|string|max:1000','chronic_detail'=>'nullable|string|max:1000']);
  DB::transaction(function() use($r,$id,$v){
   $house=DB::table('households')->where('id',$id)->lockForUpdate()->first();abort_unless($house&&$house->verification_status!=='archived',404);
   $identity=$this->identity($v['identity']??null); $this->ensureIdentityUnique($identity['hash']);
   $person=DB::table('persons')->insertGetId(['household_id'=>$id,'code'=>'P-'.Str::upper(Str::random(12)),'full_name'=>$v['full_name'],'sex'=>$v['sex'],'birth_date'=>$v['birth_date']??null,'relation'=>$v['relation'],'identity_hash'=>$identity['hash'],'identity_last4'=>$identity['last4'],'education_status'=>$v['education_status'],'orphan'=>$r->boolean('orphan'),'disability'=>$r->boolean('disability'),'chronic_condition'=>$r->boolean('chronic_condition'),'disability_detail_ciphertext'=>$this->encrypt($v['disability_detail']??null),'chronic_detail_ciphertext'=>$this->encrypt($v['chronic_detail']??null)]);
   DB::table('households')->where('id',$id)->update(['verification_status'=>'pending','verified_at'=>null,'verified_by'=>null,'updated_at'=>now()]);
   Audit::record($r->user()->id,'person.create','person',$person);
  });
  return back()->with('success','تمت إضافة الفرد؛ تحتاج الأسرة إلى إعادة التحقق.');
 }
 public function movement(Request $r,int $id){
  $v=$r->validate(['to_governorate'=>'required|string|max:100','to_district'=>'required|string|max:100','to_locality'=>'nullable|string|max:180','departure_on'=>'required|date|before_or_equal:today','arrival_on'=>'nullable|date|after_or_equal:departure_on|before_or_equal:today','reason'=>'nullable|string|max:180','movement_kind'=>'required|in:displacement,return,relocation']);
  DB::transaction(function()use($r,$id,$v){
   $h=DB::table('households')->where('id',$id)->lockForUpdate()->first();abort_unless($h&&$h->verification_status!=='archived',404);
   $last=DB::table('displacement_movements')->where('household_id',$id)->max('departure_on');
   if($last && $v['departure_on']<$last)throw ValidationException::withMessages(['departure_on'=>'الحركة الجديدة يجب ألا تسبق آخر حركة مسجلة.']);
   $move=DB::table('displacement_movements')->insertGetId(array_merge($v,['household_id'=>$id,'from_governorate'=>$h->current_governorate,'from_district'=>$h->current_district,'from_locality'=>$h->current_locality,'recorded_by'=>$r->user()->id]));
   DB::table('households')->where('id',$id)->update(['current_governorate'=>$v['to_governorate'],'current_district'=>$v['to_district'],'current_locality'=>$v['to_locality']??null,'displacement_status'=>match($v['movement_kind']){'return'=>'returned','relocation'=>'relocated',default=>'displaced'},'verification_status'=>'pending','verified_at'=>null,'verified_by'=>null,'updated_at'=>now()]);
   Audit::record($r->user()->id,'movement.create','movement',$move);
  }); return back()->with('success','تم تسجيل الحركة وتحديث موقع الأسرة.');
 }
 public function need(Request $r,int $id){
   $v=$r->validate(['person_id'=>'nullable|integer','sector_id'=>'required|exists:sectors,id','priority'=>'required|integer|between:1,4','notes'=>'nullable|string|max:1500','assessed_on'=>'required|date|before_or_equal:today']);
   DB::transaction(function()use($r,$id,$v){
    $house=DB::table('households')->where('id',$id)->lockForUpdate()->first();abort_unless($house&&$house->verification_status!=='archived',404);
    $person=$v['person_id']??null;
    if($person&&!DB::table('persons')->where('id',$person)->where('household_id',$id)->exists())throw ValidationException::withMessages(['person_id'=>'الفرد غير تابع للأسرة.']);
    $existing=DB::table('needs')->where('household_id',$id)->where('sector_id',$v['sector_id'])->where('status','open')->when($person,fn($q)=>$q->where('person_id',$person),fn($q)=>$q->whereNull('person_id'))->first();
    $data=['priority'=>$v['priority'],'assessed_on'=>$v['assessed_on'],'assessed_by'=>$r->user()->id,'notes_ciphertext'=>$this->encrypt($v['notes']??null)];
    if($existing){DB::table('needs')->where('id',$existing->id)->update($data);$needId=$existing->id;}
    else $needId=DB::table('needs')->insertGetId($data+['household_id'=>$id,'person_id'=>$person,'sector_id'=>$v['sector_id']]);
    Audit::record($r->user()->id,'need.assess','need',$needId);
   });return back()->with('success','تم حفظ تقييم الاحتياج.');
 }
 public function verify(Request $r,int $id){
  $v=$r->validate(['status'=>'required|in:verified,review']);
  DB::transaction(function()use($r,$id,$v){
   $h=DB::table('households')->where('id',$id)->lockForUpdate()->first();abort_unless($h&&$h->verification_status!=='archived',404);
   if((int)$h->created_by===(int)$r->user()->id && $r->user()->role!=='admin')throw ValidationException::withMessages(['status'=>'يجب أن يعتمد التسجيل موظف آخر.']);
   DB::table('households')->where('id',$id)->update(['verification_status'=>$v['status'],'verified_by'=>$r->user()->id,'verified_at'=>now(),'updated_at'=>now()]);
   Audit::record($r->user()->id,'household.'.$v['status'],'household',$id);
  });return back()->with('success','تم تحديث حالة التحقق.');
 }
 public function review(Request $r,int $id){
  $v=$r->validate(['reason'=>'required|string|min:5|max:2000']); abort_unless(DB::table('households')->where('id',$id)->exists(),404);
  DB::transaction(function()use($r,$id,$v){$i=DB::table('review_requests')->insertGetId(['household_id'=>$id,'filed_by'=>$r->user()->id,'reason_ciphertext'=>Crypt::encryptString($v['reason'])]);Audit::record($r->user()->id,'review.open','review',$i);});
  return back()->with('success','تم إرسال طلب المراجعة.');
 }
 private function encrypt(?string $v): ?string{return filled($v)?Crypt::encryptString($v):null;}
 private function identity(?string $identity): array {
  return \App\Services\DuplicateReview::fingerprint($identity);
 }
 private function ensureIdentityUnique(?string $hash): void {
  if($hash && DB::table('persons')->where('identity_hash',$hash)->exists())throw ValidationException::withMessages(['identity'=>'توجد وثيقة مطابقة في السجل المركزي؛ أحل الملف للمراجعة.']);
 }
}
