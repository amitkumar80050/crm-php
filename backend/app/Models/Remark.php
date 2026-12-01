<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class Remark extends Model
{
    use HasMongoIdAlias;

    protected $fillable = ['lead_id', 'user_id', 'content', 'type', 'visibility'];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attachments()
    {
        return $this->hasMany(RemarkAttachment::class);
    }
}
