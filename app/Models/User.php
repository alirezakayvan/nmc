<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable { protected $fillable=['name','email','password','role','manager_id','active']; protected $hidden=['password','remember_token']; protected function casts():array{return ['password'=>'hashed','active'=>'boolean'];} public function admin():bool{return $this->role==='admin';} public function planner():bool{return in_array($this->role,['admin','planner'],true);} }
