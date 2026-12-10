<?php

namespace App\Queries;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Models\ExportLog;
use App\Models\User;
use App\Support\StatusCounts;

final class DashboardOverview
{
    public function data(): array
    {
        $now = now();
        $statuses = StatusCounts::for(Advert::query());
        $roles = User::query()->selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role');
        $top = Advert::query()->where('status', AdvertStatus::Published)->whereNotNull('published_at')
            ->select('id', 'title', 'views', 'published_at')
            ->selectRaw('views / GREATEST(1, TIMESTAMPDIFF(DAY, published_at, ?)) AS views_per_day', [$now])
            ->orderByDesc('views_per_day')->orderByDesc('published_at')->orderByDesc('id')->limit(7)->get();

        $monthStart = $now->copy()->setTimezone(config('adverts.timezone'))->startOfMonth();
        $nextMonth = $monthStart->copy()->addMonth()->utc();
        $active = AdvertService::query()->active($now)->selectRaw('type, COUNT(*) AS total')
            ->groupBy('type')->pluck('total', 'type');
        $revenue = AdvertService::query()->where('created_at', '>=', $monthStart->utc())->where('created_at', '<', $nextMonth)
            ->selectRaw('type, SUM(price) AS revenue')->groupBy('type')->pluck('revenue', 'type');

        return [
            'statuses' => $statuses,
            'moderationCount' => $statuses[AdvertStatus::Moderation->value],
            'roles' => collect(Role::cases())->mapWithKeys(fn (Role $role) => [$role->value => (int) ($roles[$role->value] ?? 0)]),
            'top' => $top,
            'serviceStats' => collect(ServiceType::cases())->map(fn (ServiceType $type) => [
                'type' => $type,
                'active' => (int) ($active[$type->value] ?? 0),
                'revenue' => $revenue[$type->value] ?? '0.00',
            ]),
            'logs' => ExportLog::query()->with('moderator')->latest()->orderByDesc('id')->limit(5)->get(),
        ];
    }
}
