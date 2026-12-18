<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
 protected $fillable=['name','email','password','role','organization_id','active'];
 protected $hidden=['password','remember_token'];
 protected function casts(): array {return ['active'=>'boolean'];}
 public function internal(): bool {return in_array($this->role,['admin','coordinator','registrar','reviewer'],true);}
}
