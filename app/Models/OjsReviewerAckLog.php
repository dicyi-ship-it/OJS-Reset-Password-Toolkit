<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OjsReviewerAckLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['sent_at' => 'datetime', 'synced_at' => 'datetime'];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }
}
