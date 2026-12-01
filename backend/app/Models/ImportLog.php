<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class ImportLog extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'user_id', 'module', 'file_name', 'file_size', 'file_type',
        'ip_address', 'total_records', 'valid_records', 'invalid_records',
        'duplicate_records', 'imported_records', 'updated_records',
        'skipped_records', 'failed_records', 'duplicate_strategy',
        'status', 'column_mapping', 'duration_ms',
    ];

    protected function casts(): array
    {
        return ['column_mapping' => 'array'];
    }

    public function errors()
    {
        return $this->hasMany(ImportLogError::class);
    }
}
