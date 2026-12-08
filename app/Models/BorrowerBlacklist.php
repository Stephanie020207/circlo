<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowerBlacklist extends Model
{
    protected $guarded = [];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function blockedUser()
    {
        return $this->belongsTo(User::class, 'blocked_user_id');
    }
}
