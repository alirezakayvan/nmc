<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class Audit {public static function log(string $action,string $entity,?int $id,$before=null,$after=null):void {DB::table('activity_logs')->insert(['user_id'=>auth()->id(),'action'=>$action,'entity'=>$entity,'entity_id'=>$id,'before_data'=>$before===null?null:json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'after_data'=>$after===null?null:json_encode($after,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'ip'=>app()->runningInConsole()?null:request()->ip()]);}}
