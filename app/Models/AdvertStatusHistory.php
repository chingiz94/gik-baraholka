<?php

namespace App\Models;

use App\Enums\AdvertStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdvertStatusHistory extends Model
{
    protected $table = 'advert_status_history';

    public const UPDATED_AT = null;

    protected $fillable = ['moderator_id', 'from_status', 'to_status', 'reason', 'created_at'];

    protected function casts(): array
    {
        return ['from_status' => AdvertStatus::class, 'to_status' => AdvertStatus::class];
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
