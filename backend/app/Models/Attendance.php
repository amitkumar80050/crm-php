<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'user_id', 'date', 'check_in_time', 'check_out_time', 'hours_worked',
        'user_notes', 'marked_at', 'status', 'manager_id', 'manager_remarks',
        'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'check_in_time' => 'datetime',
            'check_out_time' => 'datetime',
            'marked_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'hours_worked' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }
}
