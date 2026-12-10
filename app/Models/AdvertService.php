<?php

namespace App\Models;

use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvertService extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => ServiceType::class,
            'price' => 'decimal:2',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'disabled_at' => 'immutable_datetime',
        ];
    }

    public function scopeOpen(Builder $query, \DateTimeInterface $now): Builder
    {
        return $query->whereNull('disabled_at')->where('ends_at', '>', $now);
    }

    public function scopeActive(Builder $query, \DateTimeInterface $now): Builder
    {
        return $query->open($now)->where('starts_at', '<=', $now);
    }

    public function activator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    public function disabler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disabled_by');
    }

    public function state(\DateTimeInterface $now): string
    {
        return match (true) {
            $this->disabled_at !== null => 'disabled',
            $this->starts_at > $now => 'scheduled',
            $this->ends_at <= $now => 'expired',
            default => 'active',
        };
    }
}
