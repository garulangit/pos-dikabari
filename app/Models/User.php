<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    protected $guarded = [];

    use BelongsToMerchant;
    use HasFactory;
    use Notifiable;

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'password' => 'hashed', 'email_verified_at' => 'datetime', 'session_version' => 'integer'];
    }
}
