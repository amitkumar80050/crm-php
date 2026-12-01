<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Model;

class SiteVisitMedia extends Model
{
    use HasMongoIdAlias;

    protected $fillable = [
        'site_visit_id', 'type', 'url', 'uploaded_at',
        'latitude', 'longitude', 'accuracy', 'address', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return ['uploaded_at' => 'datetime'];
    }

    public function siteVisit()
    {
        return $this->belongsTo(SiteVisit::class);
    }
}
