<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Stage extends Model
{
    use HasMongoIdAlias;

    protected $fillable = ['name', 'description', 'order', 'color', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'order' => 'integer'];
    }
}
