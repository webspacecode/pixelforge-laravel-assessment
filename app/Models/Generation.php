<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Generation extends Model
{
    protected $fillable = [
        'user_id','provider_id','idempotency_key','status','prompt','size','quality',
        'reference_images','usage','rates','error_message','image_url','image_url_expires_at',
        'estimated_provider_cost_nanos','estimated_user_cost_nanos','actual_provider_cost_nanos',
        'actual_user_cost_nanos','reserved_user_cost_nanos','settled',
        'provider_created_at','provider_started_at','provider_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'reference_images' => 'array',
            'usage' => 'array',
            'rates' => 'array',
            'settled' => 'boolean',
            'image_url_expires_at' => 'datetime',
            'provider_created_at' => 'datetime',
            'provider_started_at' => 'datetime',
            'provider_completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
