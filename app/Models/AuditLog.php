<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_user_id', 'action', 'entity_type', 'entity_id', 'before_json',
        'after_json', 'ip_address', 'created_at',
    ];

    protected function casts(): array
    {
        return ['before_json' => 'json', 'after_json' => 'json', 'created_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
