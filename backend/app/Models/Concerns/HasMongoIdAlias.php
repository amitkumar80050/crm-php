<?php

namespace App\Models\Concerns;

trait HasMongoIdAlias
{
    public function toArray(): array
    {
        $array = parent::toArray();
        if (isset($array['id']) && !isset($array['_id'])) {
            $array['_id'] = $array['id'];
        }
        return $array;
    }
}
