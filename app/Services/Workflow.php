<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class Workflow {
 public static function initialize(int $device,?int $template):void {
  $activeDepartments=DB::table('departments')->where('active',1)->pluck('id')->all();
  $stages=$template?DB::table('workflow_template_stages')->where('template_id',$template)->get():DB::table('production_stages')->where('active',1)->orderBy('position')->orderBy('id')->get()->map(fn($s)=>(object)['stage_id'=>$s->id,'position'=>$s->position,'weight'=>1,'required'=>false,'department_id'=>$s->department_id]);
  foreach($stages as $s){$key=['device_id'=>$device,'stage_id'=>$s->stage_id];$snapshot=['position'=>$s->position,'weight'=>$s->weight,'required'=>$s->required,'department_id'=>in_array($s->department_id,$activeDepartments)?$s->department_id:null];if(!DB::table('device_stage_progress')->where($key)->exists())DB::table('device_stage_progress')->insert($key+$snapshot);else DB::table('device_stage_progress')->where($key)->whereNull('position')->update($snapshot);}
  foreach(DB::table('device_stage_progress')->where('device_id',$device)->whereNull('position')->get() as $p) DB::table('device_stage_progress')->where('id',$p->id)->update(['position'=>DB::table('production_stages')->where('id',$p->stage_id)->value('position')??999]);
  if($template)foreach(DB::table('stage_dependencies')->where('template_id',$template)->get() as $dep)DB::table('device_stage_dependencies')->insert(['device_id'=>$device,'stage_id'=>$dep->stage_id,'depends_on_stage_id'=>$dep->depends_on_stage_id]);
 }
 public static function validateTemplate(int $template,int $contract,?int $type):void {
  $t=DB::table('workflow_templates')->where('id',$template)->first();$c=DB::table('contracts')->where('id',$contract)->first();
  if(!$t||!$t->active||($t->work_type_id&&$t->work_type_id!=$c?->work_type_id)||($t->device_type_id&&$t->device_type_id!=$type))throw ValidationException::withMessages(['workflow_template_id'=>'الگو با نوع کار یا نوع دستگاه سازگار نیست']);
  if(DB::table('workflow_template_stages as w')->join('production_stages as s','s.id','=','w.stage_id')->where('w.template_id',$template)->where('s.active',0)->exists())throw ValidationException::withMessages(['workflow_template_id'=>'الگو دارای مرحله غیرفعال است؛ الگوی جدید تعریف کنید']);
  if(DB::table('workflow_template_stages as w')->join('departments as d','d.id','=','w.department_id')->where('w.template_id',$template)->where('d.active',0)->exists())throw ValidationException::withMessages(['workflow_template_id'=>'واحد مسئول یکی از مراحل الگو غیرفعال است؛ الگوی جدید تعریف کنید']);
 }
 public static function requiredComplete(int $device):bool{return !DB::table('device_stage_progress')->where('device_id',$device)->where('required',1)->whereNotIn('status',Catalog::codes('stage','completed'))->exists();}
 public static function checkTransition(int $device,int $stage,string $status):void {
  $semantic=Catalog::semantic('stage',$status);$completed=Catalog::codes('stage','completed');
  if(in_array($semantic,['active','completed'],true)&&DB::table('device_stage_dependencies as d')->join('device_stage_progress as p',fn($j)=>$j->on('p.device_id','=','d.device_id')->on('p.stage_id','=','d.depends_on_stage_id'))->where('d.device_id',$device)->where('d.stage_id',$stage)->whereNotIn('p.status',$completed)->exists())throw ValidationException::withMessages(['status'=>'ابتدا مراحل پیش‌نیاز را تکمیل کنید']);
  if($semantic!=='completed'&&DB::table('device_stage_dependencies as d')->join('device_stage_progress as p',fn($j)=>$j->on('p.device_id','=','d.device_id')->on('p.stage_id','=','d.stage_id'))->where('d.device_id',$device)->where('d.depends_on_stage_id',$stage)->whereIn('p.status',array_merge(Catalog::codes('stage','active'),$completed))->exists())throw ValidationException::withMessages(['status'=>'ابتدا مراحل وابسته را به وضعیت قبل از شروع بازگردانید']);
 }
}
