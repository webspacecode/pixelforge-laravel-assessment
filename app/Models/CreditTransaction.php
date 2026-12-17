<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditTransaction extends Model
{
    protected $fillable = [
        'user_id','generation_id','type','amount_nanos','description',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
