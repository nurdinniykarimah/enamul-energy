<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'entity', 'entity_id', 'before', 'after'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, Model $model, ?array $before, ?array $after): void
    {
        static::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity' => $model->getTable(),
            'entity_id' => $model->getKey(),
            'before' => $before,
            'after' => $after,
        ]);
    }
}
