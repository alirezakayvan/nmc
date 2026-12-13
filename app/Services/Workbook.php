<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class Workbook
{
    public static function norm($v):string
    {
        return trim(preg_replace('/\s+/u',' ',strtr((string)$v,['ي'=>'ی','ك'=>'ک','‌'=>' ']))??'');
    }

    public function preview(string $path):int
    {
        $hash=hash_file('sha256',$path);
        if($id=DB::table('import_batches')->where('sha256',$hash)->value('id'))return $id;
        $book=IOFactory::load($path);
        try {
            return DB::transaction(function()use($book,$hash){
                $id=DB::table('import_batches')->insertGetId(['sha256'=>$hash]);
                foreach($book->getWorksheetIterator() as $sheet){
                    $name=self::norm($sheet->getTitle());if(strtolower($name)==='login')continue;
                    foreach($sheet->getRowIterator() as $row){
                        if($row->getRowIndex()<3)continue;$data=[];
                        $it=$row->getCellIterator('A','AB');$it->setIterateOnlyExistingCells(true);
                        foreach($it as $cell){$v=$cell->isFormula()?$cell->getOldCalculatedValue():$cell->getValue();if($v!==null&&$v!=='')$data[$cell->getColumn()]=$v;}
                        if(empty($data['B'])||str_starts_with((string)$data['B'],'#'))continue;
                        DB::table('import_rows')->insert(['batch_id'=>$id,'sheet_name'=>$name,'source_row_number'=>$row->getRowIndex(),'raw_data'=>json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
                    }
                }
                return $id;
            });
        } finally {$book->disconnectWorksheets();}
    }

    private function ref(string $table,array $key,array $extra=[]):int
    {
        return DB::table($table)->where($key)->value('id')??DB::table($table)->insertGetId($key+$extra);
    }
    private function namedRef(string $table,string $name):int
    {
        $name=self::norm($name);
        if($name==='')throw new ImportReview('نام اطلاعات پایه خالی است');
        $direct=DB::table($table)->where('name',$name)->pluck('id')->all();
        $matches=DB::table($table)->get()->filter(fn($r)=>in_array($r->id,$direct)||mb_strtolower(self::norm($r->name))===mb_strtolower($name))->values();
        if($matches->count()>1)throw new ImportReview('نام اطلاعات پایه مبهم است: '.$name);
        if($r=$matches->first()){
            if(!$r->active)throw new ImportReview('اطلاعات پایه غیرفعال است: '.$name);
            return $r->id;
        }
        return DB::table($table)->insertGetId(['name'=>$name]);
    }
    private function customer(string $name):int
    {
        $r=DB::table('customers')->where('normalized_name',$name)->first();
        if($r){if(!$r->active)throw new ImportReview('مشتری غیرفعال است: '.$name);return $r->id;}
        return DB::table('customers')->insertGetId(['normalized_name'=>$name,'name'=>$name]);
    }
    private function person($v,string $kind):?int
    {
        $n=self::norm($v);if(!$n||$n==='0')return null;
        if(!DB::table('party_roles')->where('code',$kind)->where('active',1)->exists())throw new ImportReview('نقش عملیاتی غیرفعال است: '.$kind);
        $direct=DB::table('people')->where('kind',$kind)->where('name',$n)->pluck('id')->all();
        $matches=DB::table('people')->where('kind',$kind)->get()->filter(fn($p)=>in_array($p->id,$direct)||mb_strtolower(self::norm($p->name))===mb_strtolower($n))->values();
        if($matches->count()>1)throw new ImportReview('هویت شخص مبهم است: '.$n);
        if($p=$matches->first()){if(!$p->active)throw new ImportReview('شخص یا نقش او غیرفعال است: '.$n);return $p->id;}
        // Never merge people across roles merely because their names are similar.
        $party=DB::table('parties')->insertGetId(['name'=>$n,'entity_type'=>'unknown']);
        return DB::table('people')->insertGetId(['kind'=>$kind,'name'=>$n,'party_id'=>$party]);
    }
    private function priority($value):?int
    {
        if($value===null||$value==='')return null;
        if(!is_numeric($value)||(int)$value!=(float)$value||(float)$value<0||(float)$value>100)throw new ImportReview('اولویت باید عدد صحیح بین صفر و ۱۰۰ باشد');
        $value=(int)$value;Catalog::priority($value);
        if(!DB::table('priorities')->where('priority_value',$value)->where('active',1)->exists())throw new ImportReview('اولویت غیرفعال است: '.$value);
        return $value;
    }
    private function raw($r):array{return json_decode($r->raw_data,true,512,JSON_THROW_ON_ERROR);}
    private function applyRow($r,callable $fn):void
    {
        try{
            DB::transaction($fn);
            DB::table('import_rows')->where('id',$r->id)->update(['state'=>'applied','issue'=>null]);
        }catch(ImportReview $e){
            DB::table('import_rows')->where('id',$r->id)->update(['state'=>'review','issue'=>$e->getMessage()]);
        }
    }

    public function commit(int $id):void
    {
        DB::transaction(function()use($id){
            $batch=DB::table('import_batches')->where('id',$id)->lockForUpdate()->first();abort_unless($batch&&$batch->state==='pending',409);
            $rows=DB::table('import_rows')->where('batch_id',$id)->orderBy('source_row_number')->get();$contracts=[];$devices=[];
            foreach($rows->where('sheet_name','لیست پروژه ها') as $r){
                $this->applyRow($r,function()use($r,&$contracts){
                    $a=$this->raw($r);$customer=self::norm($a['B']??'');$title=self::norm($a['E']??'');$type=self::norm($a['C']??'');
                    if(!$customer||!$title||!$type)throw new ImportReview('اطلاعات مرجع ناقص است');
                    $cid=$this->customer($customer);$pid=$this->ref('projects',['customer_id'=>$cid,'title'=>$title]);$wid=$this->namedRef('work_types',$type);
                    $number=self::norm($a['D']??'');$number=$number&&$number!=='0'?$number:null;
                    $key=['project_id'=>$pid,'work_type_id'=>$wid,'number'=>$number];$matches=DB::table('contracts')->where($key)->pluck('id');
                    if($matches->count()>1)throw new ImportReview('قرارداد تکراری است');
                    $contract=$matches->first()??DB::table('contracts')->insertGetId($key+['signed_on'=>Dates::parse($a['F']??null),'due_on'=>Dates::parse($a['G']??null),'completed_on'=>Dates::parse($a['I']??null),'legacy_completion'=>(string)($a['I']??''),'notes'=>$a['H']??null]);
                    $contracts[$customer.'|'.$title][]=['id'=>$contract,'number'=>$number,'type'=>$type];
                });
            }
            foreach($rows->where('sheet_name','شکست پروژه') as $r){
                $this->applyRow($r,function()use($r,$contracts,&$devices){
                    $a=$this->raw($r);$key=self::norm($a['B']??'').'|'.self::norm($a['C']??'');$name=self::norm($a['F']??'');$c=$contracts[$key]??[];
                    $number=self::norm($a['E']??'');$type=self::norm($a['D']??'');
                    if($number&&$number!=='0')$c=array_values(array_filter($c,fn($x)=>$x['number']===$number));
                    if($type&&$type!=='0')$c=array_values(array_filter($c,fn($x)=>$x['type']===$type));
                    if(count($c)!==1||!$name)throw new ImportReview('ارتباط قرارداد نامشخص یا نام دستگاه خالی است');
                    $k=['contract_id'=>$c[0]['id'],'name'=>$name];
                    if(DB::table('devices')->where($k)->exists())throw new ImportReview('دستگاه مشابه موجود است؛ نیازمند تعیین شناسه');
                    $did=DB::table('devices')->insertGetId($k+['manager_id'=>$this->person($a['G']??null,'manager'),'manufacturer_id'=>$this->person($a['I']??null,'manufacturer'),'engineering_on'=>Dates::parse($a['H']??null),'production_on'=>Dates::parse($a['J']??null),'nmc_due_on'=>Dates::parse($a['K']??null),'completed_on'=>Dates::parse($a['N']??null),'priority'=>$this->priority($a['L']??null),'notes'=>$a['M']??null]);
                    $devices[$key.'|'.$name][]=$did;
                });
            }
            $stageMap=DB::table('production_stages')->whereNotNull('source_column')->get()->keyBy('source_column');
            foreach($rows as $r){
                if(in_array($r->sheet_name,['لیست پروژه ها','شکست پروژه'],true))continue;
                $this->applyRow($r,function()use($r,$devices,$stageMap){
                    $a=$this->raw($r);$surface=$r->sheet_name==='پرداختکاری';
                    $key=self::norm($a[$surface?'C':'B']??'').'|'.self::norm($a[$surface?'D':'C']??'').'|'.self::norm($a[$surface?'E':'F']??'');$matches=$devices[$key]??[];
                    if(count($matches)!==1)throw new ImportReview('دستگاه متناظر قطعی نیست');$did=$matches[0];
                    if($surface){
                        $name=self::norm($a['I']??'');if(!$name)throw new ImportReview('نوع عملیات خالی است');
                        $type=$this->namedRef('operation_types',$name);
                        DB::table('surface_operations')->insert(['device_id'=>$did,'component_name'=>$a['F']??null,'operation_type'=>$name,'operation_type_id'=>$type,'registered_on'=>Dates::parse($a['B']??null),'due_on'=>Dates::parse($a['J']??null),'completed_on'=>Dates::parse($a['M']??null),'notes'=>$a['L']??null]);
                    }elseif($r->sheet_name==='مراحل کار'){
                        for($i=13;$i<=26;$i++){
                            $col=Coordinate::stringFromColumnIndex($i);if(!isset($a[$col]))continue;
                            $stage=$stageMap->get($i);
                            if(!$stage||!$stage->active)throw new ImportReview('مرحله متناظر ستون '.$col.' فعال یا تعریف‌شده نیست');
                            if(trim((string)$a[$col])===''||str_starts_with((string)$a[$col],'#'))throw new ImportReview('مقدار مرحله در ستون '.$col.' نیازمند بررسی است');
                            $key=['device_id'=>$did,'stage_id'=>$stage->id];
                            $dept=$stage->department_id&&DB::table('departments')->where('id',$stage->department_id)->where('active',1)->exists()?$stage->department_id:null;
                            if(!DB::table('device_stage_progress')->where($key)->exists())DB::table('device_stage_progress')->insert($key+['position'=>$stage->position,'weight'=>1,'required'=>false,'department_id'=>$dept]);
                            DB::table('device_stage_progress')->where($key)->update(['legacy_value'=>mb_substr((string)$a[$col],0,255)]);
                        }
                    }else{
                        $note=$a[$r->sheet_name==='جلالیان'?'M':'N']??null;
                        if($note){$dep=DB::table('departments')->where('name',$r->sheet_name)->where('active',1)->value('id');if(!$dep)throw new ImportReview('برای یادداشت شیت، واحد هم‌نامِ فعال تعریف نشده است؛ داده خام حفظ شد');DB::table('department_assignments')->updateOrInsert(['device_id'=>$did,'department_id'=>$dep],['notes'=>$note]);}
                    }
                });
            }
            DB::table('import_batches')->where('id',$id)->update(['state'=>'applied']);Audit::log('import','batch',$id);
        });
    }

    public function export(iterable $rows,array $columns,string $filename)
    {
        $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$sheet=$book->getActiveSheet();$sheet->setRightToLeft(true);$i=1;
        foreach($columns as $label)$sheet->setCellValueExplicit([$i++,1],$label,DataType::TYPE_STRING);
        $n=2;foreach($rows as $row){$i=1;foreach($columns as $key=>$label){$v=((array)$row)[$key]??'';if(in_array($key,['engineering_on','production_on','nmc_due_on','completed_on','signed_on','due_on']))$v=Dates::show($v);$sheet->setCellValueExplicit([$i++,$n],(string)$v,DataType::TYPE_STRING);}$n++;}
        return response()->streamDownload(function()use($book){(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');},$filename);
    }
}
