<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\Eligibility;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
class EligibilityTest extends TestCase {
 use DatabaseTransactions;
 private function fixture(): array {
  $admin=User::create(['name'=>'Synthetic admin','email'=>Str::uuid().'@example.test','password'=>Hash::make('TEST-ONLY-not-real-password'),'role'=>'admin','active'=>true]);
  $food=DB::table('sectors')->where('code','food')->value('id');$health=DB::table('sectors')->where('code','health')->value('id');
  $foodType=DB::table('intervention_types')->where('code','food_basket')->value('id');$healthType=DB::table('intervention_types')->where('code','health_visit')->value('id');
  DB::table('intervention_types')->whereIn('id',[$foodType,$healthType])->update(['active'=>true,'approved_by'=>$admin->id,'approved_at'=>now()]);
  $h=DB::table('households')->insertGetId(['code'=>'TEST-'.Str::random(8),'head_name'=>'Synthetic household','origin_governorate'=>'Test','origin_district'=>'Test A','current_governorate'=>'Test','current_district'=>'Test B','shelter'=>'camp','displacement_status'=>'displaced','income_band'=>'none','verification_status'=>'verified','created_by'=>$admin->id,'verified_by'=>$admin->id,'verified_at'=>now()]);
  $person=DB::table('persons')->insertGetId(['household_id'=>$h,'code'=>'TEST-P-'.Str::random(8),'full_name'=>'Synthetic person','sex'=>'unknown','relation'=>'head']);
  $day=Eligibility::today();
  DB::table('needs')->insert([['household_id'=>$h,'person_id'=>null,'sector_id'=>$food,'priority'=>3,'assessed_on'=>$day->toDateString(),'assessed_by'=>$admin->id],['household_id'=>$h,'person_id'=>$person,'sector_id'=>$health,'priority'=>4,'assessed_on'=>$day->toDateString(),'assessed_by'=>$admin->id]]);
  $org1=DB::table('organizations')->insertGetId(['name'=>'Synthetic '.Str::random(8),'kind'=>'ngo']);
  $org2=DB::table('organizations')->insertGetId(['name'=>'Synthetic '.Str::random(8),'kind'=>'association']);
  DB::table('organization_sectors')->insert([['organization_id'=>$org1,'sector_id'=>$food],['organization_id'=>$org2,'sector_id'=>$food],['organization_id'=>$org2,'sector_id'=>$health]]);
  $project=function($org,$sector,$type)use($admin,$day){return DB::table('projects')->insertGetId(['organization_id'=>$org,'sector_id'=>$sector,'intervention_type_id'=>$type,'name'=>'Synthetic project','starts_on'=>$day->subDay()->toDateString(),'ends_on'=>$day->addYear()->toDateString(),'capacity'=>100,'created_by'=>$admin->id]);};
  return compact('admin','h','person','foodType','healthType','org1','org2')+['p1'=>$project($org1,$food,$foodType),'p2'=>$project($org2,$food,$foodType),'p3'=>$project($org2,$health,$healthType)];
 }
 public function test_delivery_blocks_same_type_across_organizations_but_not_health_and_reopens_at_boundary(): void {
  $f=$this->fixture();$s=app(Eligibility::class);$id=$s->reserve($f['p1'],$f['h'],null,$f['admin']->id);
  $s->deliver($id,$f['admin']->id,null);
  $end=Eligibility::today()->addMonthsNoOverflow(3)->toDateString();
  $this->assertSame('delivered',Eligibility::status($f['h'],null,$f['foodType'])['state']);
  $this->assertSame($end,Eligibility::status($f['h'],null,$f['foodType'])['until']);
  $this->assertSame('eligible',Eligibility::status($f['h'],null,$f['foodType'],$end)['state']);
  $this->assertGreaterThan(0,$s->reserve($f['p3'],$f['h'],$f['person'],$f['admin']->id));
  $this->expectException(ValidationException::class);$s->reserve($f['p2'],$f['h'],null,$f['admin']->id);
 }
 public function test_database_exclusion_catches_direct_overlapping_insert(): void {
  $f=$this->fixture();$s=app(Eligibility::class);$id=$s->reserve($f['p1'],$f['h'],null,$f['admin']->id);
  $a=(array)DB::table('assistance_events')->find($id);unset($a['id'],$a['recipient_key']);$a['project_id']=$f['p2'];
  try{DB::transaction(fn()=>DB::table('assistance_events')->insert($a));$this->fail('Overlap accepted');}
  catch(QueryException $e){$this->assertSame('23P01',$e->getCode());}
 }
 public function test_cancellation_allows_new_reservation(): void {
  $f=$this->fixture();$s=app(Eligibility::class);$id=$s->reserve($f['p1'],$f['h'],null,$f['admin']->id);$s->cancel($id,$f['admin']->id,'Synthetic cancellation');
  $this->assertGreaterThan($id,$s->reserve($f['p2'],$f['h'],null,$f['admin']->id));
 }
 public function test_partner_cannot_view_registry_or_confirm_other_organization(): void {
  $f=$this->fixture();$s=app(Eligibility::class);$id=$s->reserve($f['p1'],$f['h'],null,$f['admin']->id);
  $partner=User::create(['name'=>'Synthetic partner','email'=>Str::uuid().'@example.test','password'=>Hash::make('TEST-ONLY-not-real-password'),'role'=>'partner','organization_id'=>$f['org2'],'active'=>true]);
  $this->actingAs($partner)->get(route('households.index'))->assertForbidden();
  $this->actingAs($partner)->get(route('households.show',$f['h']))->assertForbidden();
  $this->actingAs($partner)->post(route('referrals.deliver',$id))->assertNotFound();
  $this->actingAs($partner)->get(route('referrals.index'))->assertOk()->assertDontSee('Synthetic household');
 }
 public function test_pending_household_is_not_automatically_approved(): void {
  $f=$this->fixture();DB::table('households')->where('id',$f['h'])->update(['verification_status'=>'pending']);
  $this->expectException(ValidationException::class);app(Eligibility::class)->reserve($f['p1'],$f['h'],null,$f['admin']->id);
 }
 public function test_admin_dashboard_and_registry_render(): void {
  $f=$this->fixture();$this->actingAs($f['admin'])->get(route('dashboard'))->assertOk();
  $this->get(route('households.index'))->assertOk();
  $this->get(route('households.show',$f['h']))->assertOk();
  $this->get(route('settings'))->assertOk();
  $this->get(route('governance'))->assertOk();
 }

 public function test_targeting_shows_cross_organization_delivery_and_filters_by_state(): void {
  $f=$this->fixture();$s=app(Eligibility::class);$id=$s->reserve($f['p1'],$f['h'],null,$f['admin']->id);
  $s->deliver($id,$f['admin']->id,null);
  $this->actingAs($f['admin'])->get(route('targeting.index',['project_id'=>$f['p2'],'state'=>'delivered']))
    ->assertOk()->assertViewHas('rows',fn($rows)=>$rows->total()===1 && $rows->first()->current_status==='delivered' && $rows->first()->previous_delivery===Eligibility::today()->toDateString());
  $this->get(route('targeting.index',['project_id'=>$f['p2'],'state'=>'available']))
    ->assertOk()->assertViewHas('rows',fn($rows)=>$rows->total()===0);
  $this->get(route('targeting.index',['project_id'=>$f['p3'],'state'=>'available']))
    ->assertOk()->assertViewHas('rows',fn($rows)=>$rows->total()===1 && (int)$rows->first()->person_id===$f['person']);
 }
 public function test_targeting_bulk_person_uses_server_side_household_mapping(): void {
  $f=$this->fixture();
  $this->actingAs($f['admin'])->post(route('targeting.reserve'),['project_id'=>$f['p3'],'recipients'=>[$f['person']]])->assertRedirect();
  $this->assertDatabaseHas('assistance_events',['project_id'=>$f['p3'],'household_id'=>$f['h'],'person_id'=>$f['person'],'status'=>'reserved']);
  $this->post(route('targeting.reserve'),['project_id'=>$f['p3'],'recipients'=>[$f['person']]])->assertRedirect()->assertSessionHas('rejected');
  $this->assertSame(1,DB::table('assistance_events')->where('project_id',$f['p3'])->count());
 }
 public function test_reports_are_aggregate_date_filtered_and_restricted(): void {
  $f=$this->fixture();$s=app(Eligibility::class);$id=$s->reserve($f['p1'],$f['h'],null,$f['admin']->id);
  $s->deliver($id,$f['admin']->id,null);
  $day=Eligibility::today()->toDateString();
  $this->actingAs($f['admin'])->get(route('reports.index',['governorate'=>'Test','from'=>$day,'to'=>$day]))
    ->assertOk()->assertDontSee('Synthetic household')->assertViewHas('deliveries',fn($rows)=>$rows->count()===1 && (int)$rows->first()->events===1);
  $this->get(route('reports.export',['governorate'=>'Test','from'=>$day,'to'=>$day]))->assertOk()->assertHeader('content-type','text/csv; charset=UTF-8');
  $prior=Eligibility::today()->subDay()->toDateString();
  $this->get(route('reports.index',['governorate'=>'Test','from'=>$prior,'to'=>$prior]))->assertOk()->assertViewHas('deliveries',fn($rows)=>$rows->isEmpty());
  $partner=User::create(['name'=>'Synthetic partner','email'=>Str::uuid().'@example.test','password'=>Hash::make('TEST-ONLY-not-real-password'),'role'=>'partner','organization_id'=>$f['org2'],'active'=>true]);
  $this->actingAs($partner)->get(route('targeting.index',['project_id'=>$f['p1']]))->assertForbidden();
  $this->get(route('reports.index'))->assertForbidden();
  $this->get(route('reports.export'))->assertForbidden();
  $this->post(route('targeting.reserve'),['project_id'=>$f['p3'],'recipients'=>[$f['person']]])->assertForbidden();
 }

 public function test_readiness_returns_only_status_and_login_has_private_headers(): void {
  $response=$this->get(route('ready'));
  $response->assertOk()->assertExactJson(['status'=>'ready'])->assertHeader('X-Content-Type-Options','nosniff');
  $this->get(route('login'))->assertOk()->assertHeader('X-Frame-Options','DENY')->assertHeader('Referrer-Policy','no-referrer');
  $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
 }

 public function test_duplicate_review_normalizes_arabic_and_checks_spouse_identity_without_disclosing_document(): void {
  $f=$this->fixture();
  $identity='TEST987654';
  $hash=\App\Services\DuplicateReview::fingerprint($identity)['hash'];
  DB::table('persons')->where('id',$f['person'])->update(['full_name'=>'أَحْمَدُ علي','identity_hash'=>$hash]);
  $this->actingAs($f['admin'])->post(route('duplicates.check'),['spouse_name'=>'احمد على'])
    ->assertOk()->assertViewHas('matches',fn($rows)=>$rows->contains(fn($m)=>(int)$m->household_id===$f['h'] && (float)$m->similarity_score>=0.55));
  $this->post(route('duplicates.check'),['spouse_identity'=>$identity])
    ->assertOk()->assertDontSee($identity)->assertDontSee($hash)
    ->assertViewHas('matches',fn($rows)=>$rows->contains(fn($m)=>(int)$m->identity_match===1));
 }
 public function test_household_fsl_is_saved_without_changing_eligibility(): void {
  $f=$this->fixture();$day=Eligibility::today()->toDateString();
  $this->actingAs($f['admin'])->post(route('households.fsl',$f['h']),['assessed_on'=>$day,'days_without_food_30d'=>3,'income_disrupted'=>'1','prior_food_aid_6m'=>'1','prior_aid_org'=>'Synthetic self report'])->assertRedirect();
  $this->assertDatabaseHas('household_fsl_assessments',['household_id'=>$f['h'],'days_without_food_30d'=>3]);
  $this->assertDatabaseHas('households',['id'=>$f['h'],'verification_status'=>'verified']);
  $this->assertSame(0,DB::table('assistance_events')->where('household_id',$f['h'])->count());
  $this->get(route('households.show',$f['h']))->assertOk()->assertSee('Synthetic self report');
  $this->post(route('households.fsl',$f['h']),['assessed_on'=>$day,'days_without_food_30d'=>31])->assertSessionHasErrors('days_without_food_30d');
 }
 public function test_field_assessment_uses_site_location_and_validates_estimates(): void {
  $f=$this->fixture();$day=Eligibility::today()->toDateString();
  $this->actingAs($f['admin'])->post(route('field.site'),['name'=>'Synthetic site','governorate'=>'Test','district'=>'Test B','site_type'=>'formal','estimated_households'=>10,'counted_on'=>$day])->assertRedirect();
  $site=DB::table('field_sites')->where('name','Synthetic site')->value('id');
  $sector=DB::table('sectors')->where('code','health')->value('id');
  $this->post(route('field.assess'),['site_id'=>$site,'governorate'=>'Wrong','district'=>'Wrong','sector_id'=>$sector,'assessed_on'=>$day,'priority'=>3,'source_kind'=>'survey','estimated_households'=>10,'estimated_households_with_need'=>4])->assertRedirect();
  $this->assertDatabaseHas('field_assessments',['site_id'=>$site,'governorate'=>'Test','district'=>'Test B','estimated_households_with_need'=>4]);
  $this->get(route('field.index'))->assertOk();
  $this->post(route('field.assess'),['site_id'=>$site,'sector_id'=>$sector,'assessed_on'=>$day,'priority'=>3,'source_kind'=>'survey','estimated_households'=>10,'estimated_households_with_need'=>11])->assertSessionHasErrors('estimated_households_with_need');
 }
 public function test_coverage_overlap_warns_without_blocking_other_organizations_or_sectors(): void {
  $f=$this->fixture();$day=Eligibility::today();$v=['governorate'=>'Test','district'=>'Test B','target_group'=>'mixed','modality'=>'in_kind','target_households'=>10,'starts_on'=>$day->toDateString(),'ends_on'=>$day->addDays(5)->toDateString()];
  $this->actingAs($f['admin']);
  foreach(['p1','p2','p3'] as $p)$this->post(route('coverage.store'),$v+['project_id'=>$f[$p]])->assertRedirect();
  $this->get(route('coverage.index'))->assertOk()->assertViewHas('plans',fn($rows)=>$rows->total()===3 && $rows->filter(fn($p)=>(int)$p->overlap_count===1)->count()===2 && $rows->filter(fn($p)=>(int)$p->overlap_count===0)->count()===1);
  $this->assertSame(0,DB::table('assistance_events')->where('household_id',$f['h'])->count());
 }
 public function test_partner_cannot_access_new_coordination_or_duplicate_modules(): void {
  $f=$this->fixture();
  $partner=User::create(['name'=>'Synthetic partner','email'=>Str::uuid().'@example.test','password'=>Hash::make('TEST-ONLY-not-real-password'),'role'=>'partner','organization_id'=>$f['org2'],'active'=>true]);
  $this->actingAs($partner)->get(route('duplicates.index'))->assertForbidden();
  $this->post(route('duplicates.check'),['head_name'=>'Synthetic person'])->assertForbidden();
  $this->get(route('field.index'))->assertForbidden();
  $this->get(route('coverage.index'))->assertForbidden();
  $this->post(route('households.fsl',$f['h']),['assessed_on'=>Eligibility::today()->toDateString()])->assertForbidden();
 }
}
