<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpVerification extends Model
{
    protected $fillable = ['user_id', 'otp_hash', 'purpose', 'attempts', 'verified', 'expires_at'];

    protected function casts(): array
    {
        return ['verified' => 'boolean', 'expires_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
