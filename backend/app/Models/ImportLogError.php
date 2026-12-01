<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportLogError extends Model
{
    protected $fillable = ['import_log_id', 'row_num', 'column_name', 'raw_value', 'reason', 'suggested_fix'];

    public function importLog()
    {
        return $this->belongsTo(ImportLog::class);
    }
}
