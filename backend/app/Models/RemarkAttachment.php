<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemarkAttachment extends Model
{
    protected $fillable = ['remark_id', 'name', 'url', 'type'];

    public function remark()
    {
        return $this->belongsTo(Remark::class);
    }
}
