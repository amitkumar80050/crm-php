<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class WhatsappMessage extends Model
{
    use HasMongoIdAlias;

    protected $fillable = ['lead_id', 'phone', 'direction', 'body', 'wa_message_id', 'sent_by'];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
