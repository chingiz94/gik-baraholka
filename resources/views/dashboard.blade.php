@extends('layout')
@section('title', 'Обзор')
@section('content')
<div class="page-heading"><h1>Обзор</h1></div>
<section class="queue-hero" aria-labelledby="queue-heading">
    <div class="hero-copy">
        <h2 id="queue-heading">Очередь<br>модерации</h2>
        <a class="button primary" href="{{ route('adverts.index', ['status' => [\App\Enums\AdvertStatus::Moderation->value]]) }}">
            К модерации <span aria-hidden="true">→</span>
        </a>
    </div>
</section>
<div class="stats-grid">
    @foreach(\App\Enums\AdvertStatus::cases() as $status)
        <a class="stat-card stat-{{ $status->value }}" href="{{ route('adverts.index', ['status' => [$status->value]]) }}">
            <x-status :status="$status"/>
            <strong>{{ number_format($statuses[$status->value], 0, '', ' ') }}</strong>
            <span class="stat-arrow" aria-hidden="true"></span>
        </a>
    @endforeach
    <a class="stat-card" href="{{ route('users.index') }}">
        <span class="stat-label">Пользователи</span>
        <strong>{{ number_format($roles[\App\Enums\Role::User->value], 0, '', ' ') }}</strong>
        <span class="stat-note">Модераторов {{ $roles[\App\Enums\Role::Moderator->value] }}</span>
        <span class="stat-arrow" aria-hidden="true"></span>
    </a>
</div>
<div class="dashboard-grid">
    <section class="panel">
        <div class="panel-heading"><h2>Популярные объявления</h2><span class="muted">Топ‑7 · просмотры в сутки</span></div>
        <div class="table-scroll">
            <table>
                <thead><tr><th scope="col">Объявление</th><th scope="col" class="number">В сутки</th><th scope="col" class="number">Всего</th></tr></thead>
                <tbody>
                @forelse($top as $advert)
                    <tr>
                        <td><a class="cell-link" href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a><small>#{{ $advert->id }}</small></td>
                        <td class="number strong">{{ number_format($advert->views_per_day, 1, ',', ' ') }}</td>
                        <td class="number muted">{{ number_format($advert->views, 0, '', ' ') }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="3">Опубликованных объявлений пока нет.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel">
        <div class="panel-heading"><h2>Платные услуги</h2><span class="muted">Текущий месяц</span></div>
        <div class="service-overview">
            @foreach($serviceStats as $stat)
                <div class="service-stat">
                    <div><span class="badge service-{{ $stat['type']->value }}">{{ $stat['type']->label() }}</span><small>Активных · {{ $stat['active'] }}</small></div>
                    <strong><x-money :amount="$stat['revenue']"/></strong>
                </div>
            @endforeach
        </div>
    </section>
</div>
<section class="panel">
    <div class="panel-heading"><h2>Журнал экспорта</h2><span class="muted">Последние 5 выгрузок</span></div>
    <div class="table-scroll">
        <table>
            <thead><tr><th scope="col">Дата и время</th><th scope="col">Модератор</th><th scope="col">Фильтры и сортировка</th><th scope="col" class="number">Строк</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ \App\Support\LocalTime::display($log->created_at) }}</td>
                    <td>{{ $log->moderator->name }}</td>
                    <td>@if(array_filter($log->filters, fn ($value) => $value !== null && $value !== []))
                        <code class="wrap-code">{{ json_encode(array_filter($log->filters, fn ($value) => $value !== null && $value !== []), JSON_UNESCAPED_UNICODE) }}</code>
                    @else<span class="muted">Все объявления</span>@endif</td>
                    <td class="number">{{ $log->row_count }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="4">Здесь появятся сведения о выполненных выгрузках.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
