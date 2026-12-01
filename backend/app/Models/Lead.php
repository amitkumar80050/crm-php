<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'lead_code',
        'name',
        'company',
        'email',
        'phone',
        'address_street',
        'address_city',
        'address_state',
        'address_zip_code',
        'address_country',
        'source',
        'status',
        'assigned_to',
        'created_by',
        'current_stage_id',
        'team_id',
        'project_value',
        'notes',
        'pipeline_stage',
        'last_contact_date',
        'next_contact_date',
        'follow_up_date',
    ];

    protected function casts(): array
    {
        return [
            'project_value' => 'decimal:2',
            'last_contact_date' => 'datetime',
            'next_contact_date' => 'datetime',
            'follow_up_date' => 'datetime',
        ];
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function currentStage()
    {
        return $this->belongsTo(Stage::class, 'current_stage_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function tags()
    {
        return $this->hasMany(LeadTag::class);
    }

    public function stageHistories()
    {
        return $this->hasMany(LeadStageHistory::class);
    }

    public function remarks()
    {
        return $this->hasMany(Remark::class);
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class);
    }

    public function siteVisits()
    {
        return $this->hasMany(SiteVisit::class);
    }

    public function toArray(): array
    {
        $array = parent::toArray();
        $array['_id'] = $this->id;
        $array['LeadId'] = $this->lead_code;
        $array['projectValue'] = (float) $this->project_value;
        $array['pipelineStage'] = $this->pipeline_stage;
        $array['assignedTo'] = $this->relationLoaded('assignee') ? $this->assignee?->toArray() : $this->assigned_to;
        $array['currentStage'] = $this->relationLoaded('currentStage') ? $this->currentStage?->toArray() : $this->current_stage_id;
        $array['address'] = [
            'street' => $this->address_street,
            'city' => $this->address_city,
            'state' => $this->address_state,
            'zipCode' => $this->address_zip_code,
            'country' => $this->address_country,
        ];
        if ($this->relationLoaded('tags')) {
            $array['tags'] = $this->tags->pluck('tag')->all();
        }
        return $array;
    }
}
