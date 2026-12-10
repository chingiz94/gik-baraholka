<?php

namespace App\Actions;

use App\Enums\AdvertStatus;
use App\Models\Advert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ChangeAdvertStatus
{
    public const STALE = 'Статус объявления уже изменён другим модератором';

    public const FREE_ONLY = 'Объявление с нулевой ценой можно опубликовать только в категории «Отдам даром» или её подкатегории.';

    public function __construct(private readonly ManageAdvertServices $services) {}

    public function execute(Advert $advert, AdvertStatus $expected, AdvertStatus $target, ?string $reason, User $moderator): void
    {
        DB::transaction(function () use ($advert, $expected, $target, $reason, $moderator) {
            $locked = Advert::query()->lockForUpdate()->findOrFail($advert->id);
            $from = $locked->status;

            if ($from !== $expected) {
                throw ValidationException::withMessages(['status' => self::STALE]);
            }
            if (! in_array($target, $from->transitions(), true)) {
                throw ValidationException::withMessages(['status' => 'Этот переход статуса недоступен.']);
            }
            if ($target === AdvertStatus::Published && ! $locked->permitsFreePublication()) {
                throw ValidationException::withMessages(['status' => self::FREE_ONLY]);
            }

            $now = now();
            $locked->status = $target;
            if ($target === AdvertStatus::Published) {
                $locked->published_at ??= $now;
            }
            $locked->save();

            if ($from === AdvertStatus::Published && $target === AdvertStatus::Declined) {
                $this->services->disableAllOpen($locked, $moderator, $now);
            }

            $locked->statusHistory()->create([
                'moderator_id' => $moderator->id,
                'from_status' => $from,
                'to_status' => $target,
                'reason' => $target === AdvertStatus::Declined ? $reason : null,
                'created_at' => $now,
            ]);
        }, 3);
    }
}
