<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemReturn extends Model
{
    protected $guarded = [];

    protected $casts = [
        'return_date' => 'date',
        'is_late' => 'boolean',
        'confirmed_at' => 'datetime',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
