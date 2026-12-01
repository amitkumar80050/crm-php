<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'name', 'name_key', 'code', 'department', 'description',
        'team_lead_id', 'status', 'created_by',
    ];

    public function members()
    {
        return $this->belongsToMany(User::class, 'user_teams');
    }

    public function teamLead()
    {
        return $this->belongsTo(User::class, 'team_lead_id');
    }

    public function channels()
    {
        return $this->hasMany(TeamChannel::class);
    }
}
