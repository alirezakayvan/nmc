<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

Artisan::command('nmc:admin {email} {--name=مدیر سیستم}',function(){
 $email=trim($this->argument('email'));$name=trim($this->option('name'));
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190||$name===''||mb_strlen($name)>150){$this->error('Invalid email or name');return 1;}
 if(User::where('email',$email)->exists()){$this->error('User already exists. Use nmc:reset-password to reset password.');return 1;}
 $password=$this->secret('Password (minimum 12 characters)');
 if(strlen((string)$password)<12||strlen((string)$password)>72){$this->error('Password must be 12–72 bytes');return 1;}
 if($password!==$this->secret('Confirm password')){$this->error('Passwords do not match');return 1;}
 User::create(['name'=>$name,'email'=>$email,'password'=>Hash::make($password),'role'=>'admin','active'=>true]);$this->info('Administrator created');return 0;
});
Artisan::command('nmc:reset-password {email}',function(){
 $user=User::where('email',$this->argument('email'))->first();
 if(!$user){$this->error('User not found');return 1;}
 $password=$this->secret('New password (minimum 12 characters)');
 if(strlen((string)$password)<12||strlen((string)$password)>72){$this->error('Password must be 12–72 bytes');return 1;}
 if($password!==$this->secret('Confirm password')){$this->error('Passwords do not match');return 1;}
 $user->password=Hash::make($password);$user->remember_token=null;$user->saveOrFail();
 $this->info('Password updated');return 0;
});
Artisan::command('nmc:list-users',function(){
 $this->table(['ID','Name','Email','Role','Active'],User::orderBy('id')->get(['id','name','email','role','active'])->map(fn($u)=>[$u->id,$u->name,$u->email,$u->role,$u->active?'yes':'no'])->all());return 0;
});
Artisan::command('nmc:apply-sample {batch=1}',function(){app(\App\Services\Workbook::class)->commit((int)$this->argument('batch'));$this->info('Sample processed');});
