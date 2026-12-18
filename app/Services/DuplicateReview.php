<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DuplicateReview
{
    public static function fingerprint(?string $identity): array
    {
        if (!filled($identity)) return ['hash'=>null,'last4'=>null];
        // Preserve the existing normalization convention and fingerprint compatibility.
        $text=preg_replace('/[\s-]+/u','',strtr(strtoupper($identity),array_combine(preg_split('//u','٠١٢٣٤٥٦٧٨٩',-1,PREG_SPLIT_NO_EMPTY),str_split('0123456789'))));
        if (!preg_match('/^[A-Z0-9]{4,80}$/D',$text)) throw ValidationException::withMessages(['identity'=>'رقم الوثيقة غير صالح.']);
        return ['hash'=>hash_hmac('sha256',$text,config('app.key')),'last4'=>substr($text,-4)];
    }

    public function candidates(array $names, array $identities)
    {
        $names=array_values(array_filter(array_map(fn($n)=>trim((string)$n),$names),fn($n)=>mb_strlen($n)>=4));
        $hashes=array_values(array_filter(array_map(fn($i)=>self::fingerprint($i)['hash'],$identities)));
        if (!$names && !$hashes) throw ValidationException::withMessages(['head_name'=>'أدخل اسمًا من أربعة أحرف على الأقل أو وثيقة صالحة.']);
        // Matching is advisory. No automatic merger, denial, or eligibility change.
        $terms=[];$bindings=[];
        foreach ($names as $name) {
            $terms[]='similarity(p.normalized_name, takaful.normalize_person_name(?))';
            $bindings[]=$name;
        }
        $score=$terms?'GREATEST('.implode(',',$terms).')':'0.0';
        return DB::transaction(function() use($score,$bindings,$names,$hashes) {
            // Lower the indexed search threshold only for this transaction.
            DB::select("SELECT set_config('pg_trgm.similarity_threshold','0.55',true)");
            return DB::table('persons as p')->join('households as h','h.id','=','p.household_id')
                ->select('h.id as household_id','h.code as household_code','p.code as person_code','p.full_name','p.relation','h.current_governorate','h.current_district','h.verification_status')
                ->selectRaw($score.' AS similarity_score',$bindings)
                ->selectRaw($hashes?'CASE WHEN p.identity_hash IN ('.implode(',',array_fill(0,count($hashes),'?')).') THEN 1 ELSE 0 END AS identity_match':'0 AS identity_match',$hashes)
                ->where(function($q)use($names,$hashes) {
                    if ($hashes) $q->whereIn('p.identity_hash',$hashes);
                    foreach ($names as $name) $q->orWhereRaw('p.normalized_name % takaful.normalize_person_name(?)',[$name]);
                })
                ->orderByDesc('identity_match')->orderByDesc('similarity_score')->orderBy('p.id')->limit(20)->get();
        });
    }
}
