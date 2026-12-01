<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class LeadStageHistory extends Model
{
    use HasMongoIdAlias;

    protected $fillable = ['lead_id', 'old_stage', 'new_stage', 'changed_by', 'notes', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
