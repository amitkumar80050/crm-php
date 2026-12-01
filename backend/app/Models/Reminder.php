<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'lead_id', 'user_id', 'title', 'description', 'due_date',
        'priority', 'status', 'type', 'is_recurring', 'recurring_pattern', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'completed_at' => 'datetime',
            'is_recurring' => 'boolean',
        ];
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
