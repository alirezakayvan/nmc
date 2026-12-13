<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\Workbook;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MasterDataTest extends TestCase
{
    use DatabaseTransactions;
    private User $admin;
    private string $suffix;
    protected function setUp():void
    {
        parent::setUp();
        if(!str_ends_with(DB::getDatabaseName(),'_test'))$this->markTestSkipped('Use a dedicated migrated database ending in _test.');
        $this->suffix=bin2hex(random_bytes(5));
        $this->admin=User::create(['name'=>'Test admin','email'=>'admin-'.$this->suffix.'@example.test','password'=>Hash::make('A-local-test-password!'),'role'=>'admin','active'=>true]);
        $this->actingAs($this->admin);
    }
    private function n(string $prefix):string{return $prefix.' '.$this->suffix;}
    private function contract():int
    {
        $customer=DB::table('customers')->insertGetId(['name'=>$this->n('Customer'),'normalized_name'=>$this->n('Customer')]);
        $type=DB::table('work_types')->insertGetId(['name'=>$this->n('Work')]);
        $project=DB::table('projects')->insertGetId(['customer_id'=>$customer,'title'=>$this->n('Project')]);
        return DB::table('contracts')->insertGetId(['project_id'=>$project,'work_type_id'=>$type]);
    }
    private function party(array $roles,string $prefix='Person'):int
    {
        $name=$this->n($prefix);
        $this->post('/bases/parties',['name'=>$name,'active'=>1,'entity_type'=>'individual','roles'=>$roles])->assertRedirect('/bases?group=parties');
        return DB::table('parties')->where('name',$name)->value('id');
    }
    public function test_master_forms_render_and_unrelated_fields_rejected():void
    {
        foreach(array_keys(\App\Http\Controllers\MasterController::GROUPS) as $group)$this->get('/bases?group='.$group)->assertOk();
        $this->get('/devices/new')->assertOk();
        $this->post('/bases/customers',['name'=>$this->n('Invalid'),'active'=>1,'roles'=>['manager'],'position'=>2])->assertSessionHasErrors(['roles','position']);
        $this->assertDatabaseMissing('customers',['name'=>$this->n('Invalid')]);
        $this->post('/bases/parties',['name'=>$this->n('Invalid company'),'active'=>1,'entity_type'=>'company','roles'=>['manager']])->assertSessionHasErrors('roles');
        $code='contractor_'.$this->suffix;
        $this->post('/bases/party_roles',['name'=>$this->n('Contractor'),'active'=>1,'code'=>$code,'entity_scope'=>'company'])->assertRedirect('/bases?group=party_roles');
        $this->post('/bases/parties',['name'=>$this->n('Company'),'active'=>1,'entity_type'=>'company','roles'=>[$code,'supplier']])->assertRedirect('/bases?group=parties');
        $this->post('/bases/customers',['name'=>$this->n('Valid'),'active'=>1])->assertRedirect('/bases?group=customers');
        $this->post('/bases/customers',['name'=>$this->n('Valid'),'active'=>1])->assertSessionHasErrors('name');
    }
    public function test_multirole_identity_deactivation_and_merge_keep_role_ids():void
    {
        $party=$this->party(['manager','manufacturer']);
        $this->assertSame(2,DB::table('people')->where('party_id',$party)->count());
        $ids=DB::table('people')->where('party_id',$party)->pluck('id','kind');
        $this->post('/bases/parties/'.$party,['name'=>$this->n('Person'),'active'=>0,'entity_type'=>'individual','roles'=>['manager','manufacturer']])->assertRedirect('/bases?group=parties');
        $this->assertSame(0,DB::table('people')->where('party_id',$party)->where('active',1)->count());
        $this->post('/bases/parties/'.$party,['name'=>$this->n('Person'),'active'=>1,'entity_type'=>'individual','roles'=>['manager','manufacturer']])->assertRedirect('/bases?group=parties');
        $this->assertSame(2,DB::table('people')->where('party_id',$party)->where('active',1)->count());
        $source=$this->party(['supplier'],'Other spelling');$supplier=DB::table('people')->where('party_id',$source)->value('id');
        $this->post('/bases/merge',['source_id'=>$source,'target_id'=>$party])->assertRedirect('/bases?group=parties');
        $this->assertDatabaseHas('people',['id'=>$supplier,'party_id'=>$party,'kind'=>'supplier']);
        $this->assertDatabaseHas('people',['id'=>$ids['manager'],'party_id'=>$party]);
        $this->assertDatabaseHas('parties',['id'=>$source,'active'=>0,'merged_into_id'=>$party]);
    }
    public function test_wrong_role_and_inactive_reference_rejected():void
    {
        $contract=$this->contract();$party=$this->party(['supplier']);$supplier=DB::table('people')->where('party_id',$party)->value('id');
        $this->post('/devices/save',['contract_id'=>$contract,'name'=>$this->n('Device'),'status'=>'pending','manager_id'=>$supplier])->assertSessionHasErrors('manager_id');
        $this->post('/users',['name'=>'Manager','email'=>'m-'.$this->suffix.'@example.test','password'=>'A-local-test-password!','role'=>'manager','active'=>1,'manager_id'=>$supplier])->assertSessionHasErrors('manager_id');
        $this->post('/bases/parties/'.$party,['name'=>$this->n('Person'),'active'=>0,'entity_type'=>'individual','roles'=>['supplier']])->assertRedirect();
        $this->post('/devices/save',['contract_id'=>$contract,'name'=>$this->n('Device'),'status'=>'pending','supplier_ids'=>[$supplier]])->assertSessionHasErrors('supplier_ids.0');
    }
    public function test_workflow_dependencies_snapshot_and_custom_completion():void
    {
        $contract=$this->contract();$position=(int)DB::table('production_stages')->max('position')+1;
        $a=DB::table('production_stages')->insertGetId(['name'=>$this->n('Stage A'),'position'=>$position]);
        $b=DB::table('production_stages')->insertGetId(['name'=>$this->n('Stage B'),'position'=>$position+1]);
        $base=['name'=>$this->n('Template'),'active'=>1];
        $this->post('/bases/workflow_templates',$base+['stages'=>[['id'=>$a,'position'=>1,'weight'=>2,'dependencies'=>[$b]],['id'=>$b,'position'=>2,'weight'=>3]]])->assertSessionHasErrors('stages');
        $this->assertDatabaseMissing('workflow_templates',['name'=>$base['name']]);
        $this->post('/bases/workflow_templates',$base+['stages'=>[['id'=>$a,'position'=>1,'weight'=>2,'required'=>1],['id'=>$b,'position'=>2,'weight'=>3,'required'=>1,'dependencies'=>[$a]]]])->assertRedirect('/bases?group=workflow_templates');
        $template=DB::table('workflow_templates')->where('name',$base['name'])->value('id');
        $payload=['contract_id'=>$contract,'name'=>$this->n('Device'),'status'=>'pending'];
        $this->post('/devices/save',$payload+['workflow_template_id'=>$template])->assertRedirect('/devices');
        $device=DB::table('devices')->where('name',$payload['name'])->value('id');
        $this->assertSame(2,DB::table('device_stage_progress')->where('device_id',$device)->count());
        $this->assertDatabaseHas('device_stage_dependencies',['device_id'=>$device,'stage_id'=>$b,'depends_on_stage_id'=>$a]);
        DB::table('production_stages')->insert(['name'=>$this->n('Later stage'),'position'=>$position+2]);
        $this->assertSame(2,DB::table('device_stage_progress')->where('device_id',$device)->count());
        $this->post('/devices/'.$device.'/stage',['stage_id'=>$b,'status'=>'active'])->assertSessionHasErrors('status');
        $this->post('/devices/save/'.$device,array_replace($payload,['status'=>'completed']))->assertSessionHasErrors('status');
        $this->post('/devices/'.$device.'/stage',['stage_id'=>$a,'status'=>'completed'])->assertRedirect();
        $this->post('/devices/'.$device.'/stage',['stage_id'=>$b,'status'=>'completed'])->assertRedirect();
        $code='ready_'.$this->suffix;
        $this->post('/bases/device_statuses',['name'=>$this->n('Ready'),'active'=>1,'code'=>$code,'semantic'=>'completed','color'=>'#15803d'])->assertRedirect('/bases?group=device_statuses');
        $this->post('/devices/save/'.$device,array_replace($payload,['status'=>$code]))->assertRedirect('/devices');
        $this->get('/devices/'.$device)->assertOk();$this->get('/devices')->assertOk();$this->get('/')->assertOk();
        $this->post('/devices/'.$device.'/archive')->assertRedirect();
        $this->assertNotNull(DB::table('devices')->where('id',$device)->value('archived_at'));
        $this->post('/devices/'.$device.'/archive',['restore'=>1])->assertRedirect();
        $this->assertNull(DB::table('devices')->where('id',$device)->value('archived_at'));
    }
    public function test_import_creates_compatible_references_and_preserves_legacy_stage_value():void
    {
        $batch=DB::table('import_batches')->insertGetId(['sha256'=>hash('sha256',$this->suffix)]);
        $customer=$this->n('Import customer');$title=$this->n('Import project');$name=$this->n('Import device');$type=$this->n('Import work');
        $manager=$this->n('Import manager');$manufacturer=$this->n('Import maker');
        $rows=[['لیست پروژه ها',['B'=>$customer,'C'=>$type,'D'=>'123','E'=>$title]],['شکست پروژه',['B'=>$customer,'C'=>$title,'D'=>$type,'E'=>'123','F'=>$name,'G'=>$manager,'I'=>$manufacturer,'L'=>7]],['مراحل کار',['B'=>$customer,'C'=>$title,'F'=>$name,'V'=>1]]];
        foreach($rows as $i=>[$sheet,$data])DB::table('import_rows')->insert(['batch_id'=>$batch,'sheet_name'=>$sheet,'source_row_number'=>$i+3,'raw_data'=>json_encode($data,JSON_UNESCAPED_UNICODE)]);
        app(Workbook::class)->commit($batch);
        $d=DB::table('devices')->where('name',$name)->first();$this->assertNotNull($d);
        $this->assertDatabaseHas('people',['id'=>$d->manager_id,'kind'=>'manager','active'=>1]);
        $this->assertDatabaseHas('priorities',['priority_value'=>7]);
        $stage=DB::table('production_stages')->where('source_column',22)->value('id');
        $this->assertDatabaseHas('device_stage_progress',['device_id'=>$d->id,'stage_id'=>$stage,'status'=>'unknown','legacy_value'=>'1']);
        $this->assertSame(1,DB::table('device_stage_progress')->where('device_id',$d->id)->count());
    }
}
