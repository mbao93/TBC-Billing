<?php

namespace App\Models\Auth;

use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    protected $fillable = [
        'user_id',
        'role_id'
    ];
}
