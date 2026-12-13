<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\Catalog;
use App\Services\Workflow;
return new class extends Migration {
 // MySQL DDL commits implicitly. A completed statement is guarded on retry.
 private function fkExists(string $table,string $column,string $target):bool {
  return DB::table('information_schema.KEY_COLUMN_USAGE')->where('TABLE_SCHEMA',DB::getDatabaseName())->where('TABLE_NAME',$table)->where('COLUMN_NAME',$column)->where('REFERENCED_TABLE_NAME',$target)->exists();
 }
 private function sql(string $file):void {
  $guardColumns=['people'=>'party_id','customers'=>'active','work_types'=>'active','departments'=>'active','production_stages'=>'source_column','devices'=>'workflow_template_id','device_stage_progress'=>'position','surface_operations'=>'operation_type_id'];
  foreach(explode(';',file_get_contents(database_path('sql/'.$file))) as $sql){
   $sql=trim($sql);if($sql==='')continue;
   if(preg_match('/^CREATE TABLE\s+(\w+)/i',$sql,$m)&&Schema::hasTable($m[1]))continue;
   if(preg_match('/^INSERT INTO\s+(\w+)/i',$sql,$m)&&DB::table($m[1])->exists())continue;
   if(preg_match('/^ALTER TABLE\s+(\w+)/i',$sql,$m)){
    $table=$m[1];
    if($file==='master-upgrade.sql'&&isset($guardColumns[$table])&&Schema::hasColumn($table,$guardColumns[$table]))continue;
    if($file==='master-constraints.sql'){
     $done=match($table){
      'people'=>$this->fkExists('people','party_id','parties'),
      'devices'=>$this->fkExists('devices','priority','priorities')&&$this->fkExists('devices','status','device_statuses'),
      'device_stage_progress'=>$this->fkExists('device_stage_progress','status','stage_statuses'),
      default=>false,
     };if($done)continue;
    }
   }
   DB::unprepared($sql);
  }
 }
 public function up():void {
  $this->sql('master-upgrade.sql');
  DB::transaction(function(){
   // Names alone do not prove identity. Preserve each existing role ID.
   foreach(DB::table('people')->whereNull('party_id')->orderBy('id')->get() as $p){
    $id=DB::table('parties')->insertGetId(['name'=>$p->name]);
    DB::table('people')->where('id',$p->id)->update(['party_id'=>$id]);
   }
   foreach(array_unique(array_merge([1,2,3],DB::table('devices')->whereNotNull('priority')->distinct()->pluck('priority')->all())) as $v)Catalog::priority((int)$v);
   foreach(['devices'=>'device_statuses','device_stage_progress'=>'stage_statuses'] as $source=>$dest){
    foreach(DB::table($source)->distinct()->pluck('status') as $code)if(!DB::table($dest)->where('code',$code)->exists())DB::table($dest)->insert(['code'=>$code,'name'=>'قدیمی: '.$code,'semantic'=>'unknown','active'=>false]);
   }
   foreach(\Database\Seeders\DatabaseSeeder::STAGES as $i=>$name){
    if(!DB::table('production_stages')->where('source_column',13+$i)->exists())DB::table('production_stages')->where('name',$name)->whereNull('source_column')->update(['source_column'=>13+$i]);
   }
   // Legacy UI showed all active stages even without a progress row. Freeze that visible set plus any recorded inactive stages.
   foreach(DB::table('devices')->whereNull('workflow_template_id')->orderBy('id')->get() as $d)Workflow::initialize($d->id,null);
   foreach(DB::table('surface_operations')->whereNull('operation_type_id')->orderBy('id')->get() as $op){
    $type=Catalog::operation($op->operation_type);DB::table('surface_operations')->where('id',$op->id)->update(['operation_type_id'=>$type]);
   }
  });
  $this->sql('master-constraints.sql');
 }
 public function down():void {throw new \RuntimeException('Restore a backup to downgrade master data.');}
};
