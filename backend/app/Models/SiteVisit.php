<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'lead_id', 'assigned_to', 'created_by', 'scheduled_at', 'status',
        'address', 'priority', 'photo_url', 'latitude', 'longitude',
        'completed_at', 'notes', 'completion_notes', 'not_done_reason',
        'next_date', 'not_done_next_date',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'next_date' => 'datetime',
            'not_done_next_date' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function media()
    {
        return $this->hasMany(SiteVisitMedia::class);
    }
}
