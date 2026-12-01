<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SettingListItem extends Model
{
    protected $fillable = ['section', 'list_key', 'value', 'sort_order'];
}
