<?php
namespace App\Http\Controllers;
use App\Services\Dates;
use Illuminate\Http\Request;
class CalendarController {
 public function month(Request $r){
  $v=$r->validate(['year'=>'nullable|integer|between:1200,1600','month'=>'nullable|integer|between:1,12']);
  $today=Dates::show(today());[$ty,$tm,$td]=array_map('intval',explode('/',$today));
  $y=(int)($v['year']??$ty);$m=(int)($v['month']??$tm);
  $first=Dates::parse(sprintf('%04d/%02d/01',$y,$m));
  $offset=((int)(new \DateTimeImmutable($first))->format('w')+1)%7;
  $days=[];for($d=1;$d<=31;$d++){ $j=sprintf('%04d/%02d/%02d',$y,$m,$d);if(Dates::parse($j))$days[]=['day'=>$d,'value'=>$j]; }
  return response()->json(['year'=>$y,'month'=>$m,'offset'=>$offset,'days'=>$days,'today'=>$today]);
 }
}
