<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'recipient_id', 'sender_id', 'type', 'title', 'message',
        'link', 'entity_type', 'entity_id', 'is_read', 'read_at',
    ];

    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'read_at' => 'datetime'];
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
