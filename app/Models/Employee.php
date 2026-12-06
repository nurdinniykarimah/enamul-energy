<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    // is_active hanya diubah lewat aksi status, bukan lewat formulir.
    protected $fillable = ['user_id', 'employee_code', 'name', 'phone', 'address', 'position', 'join_date'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['join_date' => 'date', 'is_active' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
