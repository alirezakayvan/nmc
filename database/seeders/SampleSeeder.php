<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Services\Workbook;
class SampleSeeder extends Seeder {public function run():void {$this->call(DatabaseSeeder::class);$data=json_decode(file_get_contents(database_path('sample-audit.json')),true,512,JSON_THROW_ON_ERROR);$id=DB::table('import_batches')->where('sha256',$data['sha256'])->value('id');if(!$id){DB::transaction(function()use($data,&$id){$id=DB::table('import_batches')->insertGetId(['sha256'=>$data['sha256']]);foreach($data['sheets'] as $s){if($s['name']==='Login')continue;foreach($s['rows'] as $r){if($r['row']<3)continue;$a=[];foreach($r['cells'] as $k=>$v)if($v['cached']!==null&&$v['cached']!=='')$a[$k]=$v['cached'];if(empty($a['B'])||str_starts_with((string)$a['B'],'#'))continue;DB::table('import_rows')->insert(['batch_id'=>$id,'sheet_name'=>Workbook::norm($s['name']),'source_row_number'=>$r['row'],'raw_data'=>json_encode($a,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);}}});}if(DB::table('import_batches')->where('id',$id)->value('state')==='pending')app(Workbook::class)->commit($id);}}
