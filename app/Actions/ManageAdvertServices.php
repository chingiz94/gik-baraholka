<?php

namespace App\Actions;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ManageAdvertServices
{
    public function enable(Advert $advert, ServiceType $type, User $moderator): void
    {
        DB::transaction(function () use ($advert, $type, $moderator) {
            $locked = Advert::query()->lockForUpdate()->findOrFail($advert->id);
            if ($locked->status !== AdvertStatus::Published) {
                throw ValidationException::withMessages(['type' => 'Услуги доступны только для опубликованных объявлений.']);
            }

            $now = now();
            $lastEnd = $locked->services()->open($now)->where('type', $type)->max('ends_at');
            $starts = $lastEnd === null ? $now : Carbon::parse($lastEnd, 'UTC');
            $tariff = $type->tariff();

            $locked->services()->create([
                'type' => $type,
                'starts_at' => $starts,
                'ends_at' => $starts->copy()->addDays($tariff['days']),
                'price' => $tariff['price'],
                'activated_by' => $moderator->id,
                'created_at' => $now,
            ]);
        }, 3);
    }

    public function disable(Advert $advert, AdvertService $service, User $moderator): void
    {
        DB::transaction(function () use ($advert, $service, $moderator) {
            $locked = Advert::query()->lockForUpdate()->findOrFail($advert->id);
            $now = now();
            $selected = $locked->services()->open($now)->find($service->id);

            if ($selected === null) {
                throw ValidationException::withMessages(['service' => 'Эту услугу уже нельзя отключить.']);
            }

            $locked->services()->open($now)->where('type', $selected->type)
                ->where(fn (Builder $query) => $query->whereKey($selected->id)->orWhere('starts_at', '>', $now))
                ->update(['disabled_at' => $now, 'disabled_by' => $moderator->id]);
        }, 3);
    }

    /** The caller already holds the advert lock. */
    public function disableAllOpen(Advert $advert, User $moderator, DateTimeInterface $now): void
    {
        $advert->services()->open($now)->update(['disabled_at' => $now, 'disabled_by' => $moderator->id]);
    }
}
