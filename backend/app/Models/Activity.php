<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'user_id', 'user_id_snapshot', 'user_name_snapshot',
        'target_id', 'target_type', 'lead_id', 'type', 'module',
        'description', 'ip_address', 'user_agent', 'metadata',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
