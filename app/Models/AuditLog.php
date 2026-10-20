<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'action', 'entity_type', 'entity_id', 'track',
    'performed_by', 'ip_address', 'meta',
])]
class AuditLog extends Model
{
    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
