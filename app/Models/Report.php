<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $hidden = ['evidence_file'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function targetAccount(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_account_id');
    }

    public function targetListing(): BelongsTo
    {
        return $this->belongsTo(ItemListing::class, 'target_listing_id');
    }
}
