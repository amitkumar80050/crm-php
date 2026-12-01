<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class ExportTemplate extends Model
{
    use HasMongoIdAlias;

    protected $fillable = ['name', 'module', 'columns', 'filters', 'scope', 'created_by'];

    protected function casts(): array
    {
        return ['columns' => 'array', 'filters' => 'array'];
    }
}
