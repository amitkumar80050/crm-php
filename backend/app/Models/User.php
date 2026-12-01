<?php

namespace App\Models;

use App\Models\Concerns\HasMongoIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasMongoIdAlias;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'password',
        'role',
        'phone',
        'profile_picture',
        'google_id',
        'github_id',
        'linkedin_id',
        'auth_provider',
        'department',
        'is_active',
        'status',
        'email_verified',
        'email_verified_at',
        'created_by',
        'last_login',
        'is_deleted',
        'deleted_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_verified' => 'boolean',
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'last_login' => 'datetime',
            'deleted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'user_teams');
    }

    public function permissions()
    {
        return $this->hasMany(UserPermission::class);
    }

    public function leads()
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function toArray(): array
    {
        $array = parent::toArray();
        if (isset($array['id']) && !isset($array['_id'])) {
            $array['_id'] = $array['id'];
        }
        $array['userId'] = $this->user_id;
        $array['isActive'] = $this->is_active;
        $array['isDeleted'] = $this->is_deleted;
        $array['emailVerified'] = $this->email_verified;
        if ($this->relationLoaded('teams')) {
            $array['teamIds'] = $this->teams->pluck('id')->all();
        }
        if ($this->relationLoaded('permissions')) {
            $array['permissions'] = $this->permissions->pluck('permission')->all();
        }
        return $array;
    }
}
