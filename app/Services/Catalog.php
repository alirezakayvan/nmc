<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class Catalog {
 const SEMANTICS=['unknown'=>'نامشخص','pending'=>'در انتظار','active'=>'در حال انجام','completed'=>'تکمیل‌شده','blocked'=>'متوقف'];
 public static function statuses(string $scope){return DB::table($scope==='stage'?'stage_statuses':'device_statuses')->orderBy('id')->get();}
 public static function codes(string $scope,string $semantic):array{return self::statuses($scope)->where('semantic',$semantic)->pluck('code')->all();}
 public static function semantic(string $scope,string $code):?string{return self::statuses($scope)->firstWhere('code',$code)?->semantic;}
 public static function label(string $scope,?string $code):string{return self::statuses($scope)->firstWhere('code',$code)?->name??($code??'');}
 public static function activeRule(string $table,string $column='id',$previous=null){return Rule::exists($table,$column)->where(fn($q)=>$q->where(fn($b)=>$b->where('active',1)->when($previous!==null,fn($b)=>$b->orWhere($column,$previous))));}
 public static function roleRule(string $kind,$previous=null){return Rule::exists('people','id')->where('kind',$kind)->where(fn($q)=>$q->where(fn($b)=>$b->where('active',1)->when($previous!==null,fn($b)=>$b->orWhere('id',$previous))));}
 public static function priority(int $value):void {if(DB::table('priorities')->where('priority_value',$value)->exists())return;$name='اولویت '.$value;while(DB::table('priorities')->where('name',$name)->exists())$name.=' *';DB::table('priorities')->insert(['priority_value'=>$value,'name'=>$name,'sort_rank'=>max(0,$value)]);}
 public static function operation(string $name):int {return DB::table('operation_types')->where('name',$name)->value('id')??DB::table('operation_types')->insertGetId(['name'=>$name]);}
 public static function syncParty(int $party):void {$p=DB::table('parties')->where('id',$party)->first();foreach(DB::table('people')->where('party_id',$party)->get() as $r){$role=DB::table('party_roles')->where('code',$r->kind)->first();DB::table('people')->where('id',$r->id)->update(['name'=>$p->name,'active'=>(bool)$p->active&&(bool)$r->assigned&&(bool)$role->active]);}}
}
