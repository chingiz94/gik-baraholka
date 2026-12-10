<?php

namespace App\Models;

use App\Enums\AdvertStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Advert extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => AdvertStatus::class,
            'price' => 'decimal:2',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(AdvertPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function firstPhoto(): HasOne
    {
        return $this->hasOne(AdvertPhoto::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    public function services(): HasMany
    {
        return $this->hasMany(AdvertService::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(AdvertStatusHistory::class);
    }

    public function permitsFreePublication(): bool
    {
        return $this->price !== '0.00' || $this->category->slug === 'free' || $this->category->parent?->slug === 'free';
    }
}
