<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class TeamChannel extends Model
{
    use HasMongoIdAlias;

    protected $fillable = ['team_id', 'name', 'created_by'];

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function messages()
    {
        return $this->hasMany(TeamMessage::class, 'channel_id');
    }
}
