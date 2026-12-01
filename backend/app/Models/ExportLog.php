<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class ExportLog extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'user_id', 'role', 'module', 'export_type', 'format',
        'filters', 'columns', 'record_count', 'ip_address',
        'user_agent', 'duration_ms', 'status', 'error_message',
    ];

    protected function casts(): array
    {
        return ['filters' => 'array', 'columns' => 'array'];
    }
}
