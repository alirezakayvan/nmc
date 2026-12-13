<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\Device;
use App\Services\{Audit,Catalog,Dates};
class DeviceActionsController {
 private function fail(string $message):never{throw ValidationException::withMessages(['operation'=>$message]);}
 private function stageTouched(int $device,int $stage):bool {
  return DB::table('activity_logs')->where('entity','device')->where('entity_id',$device)->where('action','stage')->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(before_data, '$.stage_id')) = ?",[(string)$stage])->exists();
 }
 private function lock(Request $r,int $id,bool $planner=false){
  $d=Device::lockForUpdate()->findOrFail($id);
  abort_unless($r->user()->planner()||(!$planner&&$r->user()->role==='manager'&&$r->user()->manager_id!==null&&$d->manager_id==$r->user()->manager_id),403);
  abort_if($d->archived_at,409);return $d;
 }
 public function addStage(Request $r,int $id){
  $v=$r->validate(['stage_id'=>['required',Catalog::activeRule('production_stages')],'weight'=>'required|integer|between:1,100','required'=>'sometimes|boolean','slot'=>'sometimes|integer|min:0|max:999']);
  DB::transaction(function()use($r,$id,$v){$d=$this->lock($r,$id,true);
   if(Catalog::semantic('device',$d->status)==='completed')$this->fail('ابتدا دستگاه را از وضعیت تکمیل خارج کنید');
   $s=DB::table('production_stages')->where('id',$v['stage_id'])->where('active',1)->first();if(!$s)$this->fail('مرحله فعال نیست');
   $rows=DB::table('device_stage_progress')->where('device_id',$id)->orderBy('position')->orderBy('stage_id')->lockForUpdate()->get();
   if($rows->contains('stage_id',$s->id))$this->fail('مرحله قبلاً تخصیص یافته است');
   $slot=$v['slot']??$rows->count();if($slot>$rows->count()||$rows->count()>=999)$this->fail('محل درج معتبر نیست؛ صفحه را تازه کنید');
   $dept=$s->department_id&&DB::table('departments')->where('id',$s->department_id)->where('active',1)->exists()?$s->department_id:null;
   foreach($rows as $i=>$row){$position=$i+1+($i>=$slot?1:0);if($row->position!=$position){DB::table('device_stage_progress')->where('id',$row->id)->update(['position'=>$position]);Audit::log('stage_resequence','device',$id,['stage_id'=>$row->stage_id,'position'=>$row->position],['stage_id'=>$row->stage_id,'position'=>$position]);}}
   $data=['device_id'=>$id,'stage_id'=>$s->id,'position'=>$slot+1,'weight'=>$v['weight'],'required'=>$v['required']??false,'department_id'=>$dept];DB::table('device_stage_progress')->insert($data);Audit::log('stage_add','device',$id,null,$data);
  });return back()->with('ok','مرحله افزوده شد');
 }
 public function deleteStage(Request $r,int $id,int $stage){DB::transaction(function()use($r,$id,$stage){$d=$this->lock($r,$id,true);$p=DB::table('device_stage_progress')->where(['device_id'=>$id,'stage_id'=>$stage])->lockForUpdate()->first();abort_unless($p,404);if(Catalog::semantic('device',$d->status)==='completed'||$p->required||!in_array(Catalog::semantic('stage',$p->status),['unknown','pending'],true)||$p->started_on||$p->finished_on||$p->notes||$p->responsible_id||$p->legacy_value!==null||$this->stageTouched($id,$stage)||DB::table('device_stage_dependencies')->where('device_id',$id)->where(fn($q)=>$q->where('stage_id',$stage)->orWhere('depends_on_stage_id',$stage))->exists())$this->fail('مرحله دارای سابقه، پیش‌نیاز یا الزام است و قابل حذف نیست');DB::table('device_stage_progress')->where('id',$p->id)->delete();Audit::log('stage_remove','device',$id,$p);});return back()->with('ok','مرحله حذف شد');}
 public function deleteDevice(Request $r,int $id){DB::transaction(function()use($r,$id){$d=$this->lock($r,$id,true);if(!in_array(Catalog::semantic('device',$d->status),['unknown','pending'],true))$this->fail('فقط دستگاه شروع‌نشده قابل حذف است');foreach(['device_stage_progress','device_components','department_assignments','surface_operations','comments','attachments','archive_history','device_stage_dependencies','device_suppliers'] as $table)if(DB::table($table)->where('device_id',$id)->exists())$this->fail('دستگاه دارای اطلاعات وابسته است؛ از بایگانی استفاده کنید');Audit::log('delete','device',$id,$d->getAttributes());$d->delete();});return redirect('/devices')->with('ok','دستگاه حذف شد');}
 public function editSurface(Request $r,int $id,int $record){foreach(['registered_on','due_on','completed_on'] as $k)if($r->filled($k))$r->merge([$k=>Dates::parse($r->input($k))??'invalid']);$old=DB::table('surface_operations')->where(['device_id'=>$id,'id'=>$record])->first();abort_unless($old,404);$v=$r->validate(['component_name'=>'nullable|string|max:255','operation_type_id'=>['required',Catalog::activeRule('operation_types','id',$old->operation_type_id)],'registered_on'=>'nullable|date_format:Y-m-d','due_on'=>'nullable|date_format:Y-m-d','completed_on'=>'nullable|date_format:Y-m-d','notes'=>'nullable|string|max:5000']);DB::transaction(function()use($r,$id,$record,$v){$this->lock($r,$id);$q=DB::table('surface_operations')->where(['device_id'=>$id,'id'=>$record]);$before=$q->lockForUpdate()->first();abort_unless($before,404);$data=$v+['operation_type'=>DB::table('operation_types')->where('id',$v['operation_type_id'])->value('name')];$q->update($data);Audit::log('surface_update','device',$id,$before,$data);});return back()->with('ok','عملیات ویرایش شد');}
 public function editComment(Request $r,int $id,int $record){$v=$r->validate(['body'=>'required|string|max:5000']);DB::transaction(function()use($r,$id,$record,$v){$this->lock($r,$id);$q=DB::table('comments')->where(['device_id'=>$id,'id'=>$record]);$before=$q->lockForUpdate()->first();abort_unless($before,404);abort_unless($r->user()->planner()||$before->user_id==$r->user()->id,403);$q->update($v);Audit::log('comment_update','device',$id,$before,$v);});return back()->with('ok','توضیح ویرایش شد');}
 private function remove(Request $r,int $id,int $record,string $table){$path=DB::transaction(function()use($r,$id,$record,$table){$this->lock($r,$id);$q=DB::table($table)->where(['device_id'=>$id,'id'=>$record]);$before=$q->lockForUpdate()->first();abort_unless($before,404);if($table!=='surface_operations')abort_unless($r->user()->planner()||$before->user_id==$r->user()->id,403);$q->delete();Audit::log($table.'_delete','device',$id,$before);return $table==='attachments'?$before->path:null;});if($path)Storage::disk('local')->delete($path);return back()->with('ok','رکورد حذف شد');}
 public function deleteSurface(Request $r,int $id,int $record){return $this->remove($r,$id,$record,'surface_operations');}
 public function deleteComment(Request $r,int $id,int $record){return $this->remove($r,$id,$record,'comments');}
 public function deleteFile(Request $r,int $id,int $record){return $this->remove($r,$id,$record,'attachments');}
 public function configureStage(Request $r,int $id,int $stage){
  $v=$r->validate(['weight'=>'required|integer|between:1,100','position'=>'required|integer|between:1,999','required'=>'required|boolean']);
  DB::transaction(function()use($r,$id,$stage,$v){$d=$this->lock($r,$id,true);$p=DB::table('device_stage_progress')->where(['device_id'=>$id,'stage_id'=>$stage])->lockForUpdate()->first();abort_unless($p,404);
   if(Catalog::semantic('device',$d->status)==='completed'||!in_array(Catalog::semantic('stage',$p->status),['unknown','pending'],true)||$p->started_on||$p->finished_on||$p->notes||$p->responsible_id||$p->legacy_value!==null||$this->stageTouched($id,$stage))$this->fail('تنظیمات مرحله دارای سابقه قابل تغییر نیست');
   if(DB::table('device_stage_progress')->where('device_id',$id)->where('position',$v['position'])->where('stage_id','!=',$stage)->exists())$this->fail('ترتیب مرحله تکراری است');
   DB::table('device_stage_progress')->where('id',$p->id)->update($v);Audit::log('stage_configure','device',$id,$p,$v+['stage_id'=>$stage]);
  });return back()->with('ok','تنظیمات مرحله ذخیره شد');
 }
 public function renameFile(Request $r,int $id,int $record){
  $v=$r->validate(['name'=>['required','string','max:250',function($attribute,$value,$fail){if(preg_match('~[\\\\/\x00-\x1f\x7f]~',$value))$fail('نام فایل نباید شامل مسیر یا نویسه کنترلی باشد');}]]);
  DB::transaction(function()use($r,$id,$record,$v){$this->lock($r,$id);$q=DB::table('attachments')->where(['device_id'=>$id,'id'=>$record]);$before=$q->lockForUpdate()->first();abort_unless($before,404);abort_unless($r->user()->planner()||$before->user_id==$r->user()->id,403);$q->update($v);Audit::log('attachment_rename','device',$id,$before,$v);});return back()->with('ok','نام نمایشی فایل ذخیره شد');
 }
}
