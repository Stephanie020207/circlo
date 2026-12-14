<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingPhoto extends Model
{
    protected $fillable = ['photo', 'position'];

    public function itemListing(): BelongsTo
    {
        return $this->belongsTo(ItemListing::class);
    }
}
