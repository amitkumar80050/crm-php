<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasMongoIdAlias;

    protected $fillable = ['name', 'description'];

    public function permissions()
    {
        return $this->hasMany(RolePermission::class);
    }
}
