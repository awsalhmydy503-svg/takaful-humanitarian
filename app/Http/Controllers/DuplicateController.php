<?php
namespace App\Http\Controllers;

use App\Services\Audit;
use App\Services\DuplicateReview;
use Illuminate\Http\Request;

class DuplicateController
{
    public function index() { return view('duplicates',['matches'=>null]); }
    public function check(Request $request, DuplicateReview $service) {
        $v=$request->validate(['head_name'=>'nullable|string|max:180','spouse_name'=>'nullable|string|max:180','identity'=>'nullable|string|max:80','spouse_identity'=>'nullable|string|max:80']);
        $matches=$service->candidates([$v['head_name']??null,$v['spouse_name']??null],[$v['identity']??null,$v['spouse_identity']??null]);
        Audit::record($request->user()->id,'duplicate.search','registry',0,['match_count'=>$matches->count()]);
        return view('duplicates',compact('matches'));
    }
}
