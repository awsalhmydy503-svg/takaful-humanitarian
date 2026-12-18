<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class Audit {
 public static function record(int $actor,string $action,string $entity,int $id,array $meta=[]): void {
  DB::table('audit_logs')->insert(['actor_id'=>$actor,'action'=>$action,'entity_type'=>$entity,'entity_id'=>$id,'meta'=>json_encode($meta,JSON_THROW_ON_ERROR),'created_at'=>now()]);
 }
}
