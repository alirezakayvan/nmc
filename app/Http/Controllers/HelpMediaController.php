<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
class HelpMediaController {
 const KEYS=['overview','bases','devices','workflow','documents','archive','reports','users'];
 public static function existing(string $key): ?string {
  if(!in_array($key,self::KEYS,true))return null;
  $path=storage_path('app/private/help-images/'.$key.'.img');
  return is_file($path)?$path:null;
 }
 public function show(string $key){
  $path=self::existing($key);abort_unless($path,404);
  $info=getimagesize($path);abort_unless($info&&in_array($info['mime'],['image/png','image/jpeg','image/webp'],true),404);
  return response()->file($path,['Content-Type'=>$info['mime'],'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
 public function update(Request $r,string $key){
  abort_unless($r->user()->admin(),403);abort_unless(in_array($key,self::KEYS,true),404);
  $r->validate(['image'=>'required|file|mimes:png,jpg,jpeg,webp|max:5120']);
  $file=$r->file('image');$info=@getimagesize($file->getRealPath());
  if(!$info||!in_array($info['mime'],['image/png','image/jpeg','image/webp'],true)||$info[0]>6000||$info[1]>6000||$info[0]*$info[1]>20000000)throw ValidationException::withMessages(['image'=>'تصویر معتبر با ابعاد حداکثر ۶۰۰۰ پیکسل و ۲۰ مگاپیکسل انتخاب کنید.']);
  $dir=storage_path('app/private/help-images');File::ensureDirectoryExists($dir,0750,true);
  $temp=tempnam($dir,'upload-');if($temp===false)throw new \RuntimeException('Cannot create temporary image');
  try {if(!copy($file->getRealPath(),$temp)||!rename($temp,$dir.'/'.$key.'.img'))throw new \RuntimeException('Cannot store image');}finally{if(is_file($temp))unlink($temp);}
  return redirect('/help#help-'.($key==='bases'?'setup':$key))->with('ok','تصویر راهنما بروزرسانی شد.');
 }
}
