<?php

namespace App\Providers;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Models\Advert;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('moderate', fn (User $user): bool => $user->role === Role::Moderator);
        Paginator::defaultView('pagination');

        View::composer('layout', function (\Illuminate\View\View $view): void {
            if (auth()->check() && ! array_key_exists('moderationCount', $view->getData())) {
                $view->with('moderationCount', Advert::query()->where('status', AdvertStatus::Moderation)->count());
            }
        });
    }
}
