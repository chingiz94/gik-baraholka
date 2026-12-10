<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExportLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['moderator_id', 'filters', 'row_count', 'created_at'];

    protected function casts(): array
    {
        return ['filters' => 'array'];
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
