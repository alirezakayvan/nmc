<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder {
 public const STAGES=['BOM','نقشه‌ها','برون‌سپاری‌ها','بررسی موجودی','سفارش خرید','خرید','ساخت','نقاشی','پرداخت‌کاری','برق','لیبل‌ها و پلاک‌ها','تست دستگاه','چیدمان خط','تمیزکاری و بسته‌بندی'];
 public function run():void {
  foreach(self::STAGES as $i=>$name){
   $col=13+$i;if(DB::table('production_stages')->where('source_column',$col)->exists())continue;
   $existing=DB::table('production_stages')->where('name',$name)->first();
   if($existing){if(!$existing->source_column)DB::table('production_stages')->where('id',$existing->id)->update(['source_column'=>$col]);}
   else {$position=$i+1;if(DB::table('production_stages')->where('position',$position)->exists())$position=(DB::table('production_stages')->max('position')??0)+1;DB::table('production_stages')->insert(['name'=>$name,'position'=>$position,'source_column'=>$col]);}
  }
 }
}
