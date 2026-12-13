<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
class CompactUiTest extends TestCase {
 use DatabaseTransactions;
 private User $admin;
 private string $suffix;
 protected function setUp():void{parent::setUp();if(!str_ends_with(DB::getDatabaseName(),'_test'))$this->markTestSkipped('Dedicated migrated and seeded _test database required');$this->suffix=bin2hex(random_bytes(5));$this->admin=User::create(['name'=>'UI Admin','email'=>'ui-'.$this->suffix.'@example.test','password'=>'A-local-test-password!','role'=>'admin','active'=>1]);$this->actingAs($this->admin);}
 private function references():array {$name='Customer '.$this->suffix;$customer=DB::table('customers')->insertGetId(['name'=>$name,'normalized_name'=>$name]);$type=DB::table('work_types')->insertGetId(['name'=>'Work '.$this->suffix]);return [$customer,$type];}
 public function test_compact_login_and_calendar():void {
  $this->get('/calendar/jalali?year=1399&month=12')->assertOk()->assertJsonCount(30,'days');
  $this->get('/calendar/jalali?year=1400&month=12')->assertOk()->assertJsonCount(29,'days');
  $this->getJson('/calendar/jalali?year=1405&month=13')->assertUnprocessable();
  auth()->logout();$this->get('/login')->assertOk()->assertSee('login-card',false)->assertDontSee('id="theme"',false)->assertDontSee('کنترل دستگاه‌ها');
 }
 public function test_manual_stages_and_deletion_safety():void{
  [$customer,$type]=$this->references();$p=DB::table('projects')->insertGetId(['customer_id'=>$customer,'title'=>'P']);$c=DB::table('contracts')->insertGetId(['project_id'=>$p,'work_type_id'=>$type]);
  $this->postJson('/devices/save',['name'=>'D '.$this->suffix,'contract_id'=>$c,'status'=>'pending','nmc_due_on'=>'1405/09/19'])->assertOk()->assertJson(['ok'=>true]);
  $id=DB::table('devices')->where('name','D '.$this->suffix)->value('id');$this->assertNotNull($id);$this->assertSame(0,DB::table('device_stage_progress')->where('device_id',$id)->count());
  $stage=DB::table('production_stages')->insertGetId(['name'=>'Stage '.$this->suffix,'position'=>1+(int)DB::table('production_stages')->max('position')]);
  $this->post('/devices/'.$id.'/stages/add',['stage_id'=>$stage,'weight'=>5,'required'=>0])->assertRedirect();$this->assertDatabaseHas('device_stage_progress',['device_id'=>$id,'stage_id'=>$stage,'weight'=>5]);
  $this->post('/devices/'.$id.'/stages/'.$stage.'/configure',['weight'=>9,'position'=>2,'required'=>0])->assertRedirect();$this->assertDatabaseHas('device_stage_progress',['device_id'=>$id,'stage_id'=>$stage,'weight'=>9]);
  $this->post('/devices/'.$id.'/stage',['stage_id'=>$stage,'status'=>'active'])->assertRedirect();
  $this->post('/devices/'.$id.'/stages/'.$stage.'/delete')->assertSessionHasErrors('operation');
  $this->post('/projects/'.$c.'/delete')->assertSessionHasErrors('operation');
  $this->get('/devices/'.$id)->assertOk()->assertSee('data-detail-tab',false);
  $this->get('/devices')->assertOk()->assertSee('data-modal',false)->assertSee('data-default="0"',false);
  $this->get('/')->assertOk();
 }
 public function test_project_and_contract_create_edit_delete():void {
  [$customer,$type]=$this->references();$title='P '.$this->suffix;
  $this->postJson('/project-records',['customer_id'=>$customer,'title'=>$title])->assertOk();$p=DB::table('projects')->where('title',$title)->value('id');$this->assertNotNull($p);
  $this->postJson('/projects',['project_id'=>$p,'work_type_id'=>$type,'number'=>'42','due_on'=>'1405/09/19'])->assertOk();$c=DB::table('contracts')->where('project_id',$p)->value('id');$this->assertNotNull($c);
  $this->postJson('/projects/'.$c,['project_id'=>$p,'work_type_id'=>$type,'number'=>'43'])->assertOk();$this->assertDatabaseHas('contracts',['id'=>$c,'number'=>'43']);
  $this->post('/project-records/'.$p.'/delete')->assertSessionHasErrors('operation');
  $this->post('/projects/'.$c.'/delete')->assertRedirect();$this->assertDatabaseMissing('contracts',['id'=>$c]);
  $this->post('/project-records/'.$p.'/delete')->assertRedirect();$this->assertDatabaseMissing('projects',['id'=>$p]);
  $this->get('/projects')->assertOk();
 }
 public function test_base_delete_guards():void {
  [$customer,$type]=$this->references();DB::table('projects')->insert(['customer_id'=>$customer,'title'=>'P']);
  $this->post('/bases/customers/'.$customer.'/delete')->assertSessionHasErrors('operation');
  $this->post('/bases/work_types/'.$type.'/delete')->assertRedirect('/bases?group=work_types');$this->assertDatabaseMissing('work_types',['id'=>$type]);
  $this->get('/bases?group=parties')->assertOk();
 }
 public function test_dashboard_lists_use_same_semantics_and_completed_moves_without_archive():void{
  [$customer,$type]=$this->references();$p=DB::table('projects')->insertGetId(['customer_id'=>$customer,'title'=>'P']);$c=DB::table('contracts')->insertGetId(['project_id'=>$p,'work_type_id'=>$type]);
  $names=[];foreach(['pending','completed','active'] as $status){$name=$this->suffix.' '.$status;$this->postJson('/devices/save',['name'=>$name,'contract_id'=>$c,'status'=>$status])->assertOk();$names[$status]=DB::table('devices')->where('name',$name)->value('id');}
  DB::table('devices')->where('id',$names['active'])->update(['nmc_due_on'=>today()->subDay()->toDateString()]);
  $this->get('/devices?view=completed')->assertOk()->assertViewHas('rows',fn($rows)=>$rows->total()===DB::table('devices as d')->join('device_statuses as ds','ds.code','=','d.status')->where('ds.semantic','completed')->count());
  $controller=app(\App\Http\Controllers\DeviceController::class);
  foreach(['current'=>[$names['pending'],$names['active']],'completed'=>[$names['completed']],'late'=>[$names['active']],'archive'=>[]] as $mode=>$expected){$r=\Illuminate\Http\Request::create('/devices','GET',['view'=>$mode]);$r->setUserResolver(fn()=>$this->admin);$ids=$controller->filtered($r)->whereIn('d.id',array_values($names))->pluck('d.id')->map(fn($id)=>(int)$id)->sort()->values()->all();sort($expected);$this->assertSame(array_map('intval',$expected),$ids);}
  $this->postJson('/devices/save/'.$names['pending'],['name'=>$this->suffix.' pending','contract_id'=>$c,'status'=>'completed'])->assertOk();$this->assertNull(DB::table('devices')->where('id',$names['pending'])->value('archived_at'));
  $this->get('/')->assertOk()->assertSee('/devices?view=completed',false)->assertSee('/devices?view=late',false);
  $this->post('/devices/'.$names['completed'].'/archive')->assertRedirect();$this->get('/devices?archive=1')->assertOk()->assertSee('بایگانی دستگاه‌ها');
 }
 public function test_combined_document_form_requires_content_and_allows_comment_or_file():void{
  [$customer,$type]=$this->references();$p=DB::table('projects')->insertGetId(['customer_id'=>$customer,'title'=>'P']);$c=DB::table('contracts')->insertGetId(['project_id'=>$p,'work_type_id'=>$type]);
  $this->postJson('/devices/save',['name'=>'Doc '.$this->suffix,'contract_id'=>$c,'status'=>'pending'])->assertOk();$id=DB::table('devices')->where('name','Doc '.$this->suffix)->value('id');
  $this->postJson('/devices/'.$id.'/documents',[])->assertUnprocessable();
  $this->post('/devices/'.$id.'/documents',['body'=>'Test note'])->assertRedirect();$this->assertDatabaseHas('comments',['device_id'=>$id,'body'=>'Test note']);
  \Illuminate\Support\Facades\Storage::fake('local');$file=\Illuminate\Http\UploadedFile::fake()->create('test.pdf',5,'application/pdf');
  $this->post('/devices/'.$id.'/documents',['body'=>'Second note','file'=>$file])->assertRedirect();$this->assertDatabaseHas('comments',['device_id'=>$id,'body'=>'Second note']);$attachment=DB::table('attachments')->where('device_id',$id)->first();$this->assertNotNull($attachment);\Illuminate\Support\Facades\Storage::disk('local')->assertExists($attachment->path);
  $this->post('/devices/'.$id.'/documents',['file'=>\Illuminate\Http\UploadedFile::fake()->create('file-only.pdf',3,'application/pdf')])->assertRedirect();$this->assertDatabaseHas('attachments',['device_id'=>$id,'name'=>'file-only.pdf']);
 }
 public function test_archive_after_save_and_stage_insertion():void {
  [$customer,$type]=$this->references();$project=DB::table('projects')->insertGetId(['customer_id'=>$customer,'title'=>'P']);$contract=DB::table('contracts')->insertGetId(['project_id'=>$project,'work_type_id'=>$type]);
  $name='Workflow '.$this->suffix;$payload=['name'=>$name,'contract_id'=>$contract,'status'=>'pending'];
  $this->postJson('/devices/save',$payload)->assertOk();$id=DB::table('devices')->where('name',$name)->value('id');
  $ids=[];foreach(['A','B','C'] as $label){$ids[]=DB::table('production_stages')->insertGetId(['name'=>$label.$this->suffix,'position'=>1+(int)DB::table('production_stages')->max('position')]);}
  foreach([[$ids[0],0],[$ids[2],1],[$ids[1],1]] as [$stage,$slot])$this->post('/devices/'.$id.'/stages/add',['stage_id'=>$stage,'slot'=>$slot,'weight'=>1])->assertRedirect();
  $actual=DB::table('device_stage_progress')->where('device_id',$id)->orderBy('position')->pluck('stage_id')->map(fn($v)=>(int)$v)->all();$this->assertSame(array_map('intval',$ids),$actual);
  $this->get('/devices/'.$id)->assertOk()->assertSee('workflow-track',false)->assertSee('stage-dialog-',false);
  $this->post('/devices/'.$id.'/stages/'.$ids[1].'/delete')->assertRedirect();$this->assertDatabaseMissing('device_stage_progress',['device_id'=>$id,'stage_id'=>$ids[1]]);
  $this->postJson('/devices/save/'.$id,$payload+['archive_after_save'=>1])->assertUnprocessable();
  $payload['status']='completed';$this->postJson('/devices/save/'.$id,$payload+['archive_after_save'=>1])->assertOk();
  $this->assertNotNull(DB::table('devices')->where('id',$id)->value('archived_at'));$this->assertDatabaseHas('archive_history',['device_id'=>$id,'action'=>'archive']);
  $this->post('/devices/'.$id.'/archive',['restore'=>1])->assertRedirect();$this->assertNull(DB::table('devices')->where('id',$id)->value('archived_at'));
 }
}
