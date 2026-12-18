<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
   DB::unprepared(file_get_contents(database_path('schema/001_core.sql')));
 }
 public function down(): void {
   // Intentionally no automatic destructive rollback of beneficiary records.
   throw new RuntimeException('Destructive rollback disabled. Use a verified backup and explicit recovery procedure.');
 }
};
