<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {public function up():void {foreach(explode(';',file_get_contents(database_path('sql/schema.sql'))) as $sql){if(trim($sql)!=='') DB::unprepared($sql);}} public function down():void {foreach(['device_suppliers','attachments','comments','archive_history','activity_logs','users','import_rows','import_batches','department_assignments','surface_operations','device_components','device_stage_progress','production_stages','devices','people','departments','contracts','projects','work_types','customers'] as $t) DB::statement('DROP TABLE IF EXISTS '.$t);}};
