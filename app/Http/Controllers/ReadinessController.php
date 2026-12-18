<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class ReadinessController
{
    public function __invoke()
    {
        try {
            app('encrypter');
            // Verify the application's actual private database and schema,
            // without returning any record, connection string or error details.
            foreach (['users','households','assistance_events','sessions','field_sites','field_assessments','household_fsl_assessments','coverage_plans'] as $table) {
                DB::table($table)->selectRaw('1')->limit(1)->get();
            }
            return response()->json(['status'=>'ready']);
        } catch (\Throwable $e) {
            return response()->json(['status'=>'not_ready'],503);
        }
    }
}
