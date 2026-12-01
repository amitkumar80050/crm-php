<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class TeamMessage extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'channel_id', 'team_id', 'sender_id', 'sender_name',
        'message', 'crm_reference_type', 'crm_reference_id',
        'reply_to_id', 'deleted_at',
    ];

    protected function casts(): array
    {
        return ['deleted_at' => 'datetime'];
    }

    public function channel()
    {
        return $this->belongsTo(TeamChannel::class, 'channel_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function readByUsers()
    {
        return $this->belongsToMany(User::class, 'team_message_reads');
    }
}
