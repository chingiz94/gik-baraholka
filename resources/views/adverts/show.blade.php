@extends('layout')
@section('title', $advert->title)
@section('content')
<a class="back-link" href="{{ route('adverts.index') }}">← Объявления</a>
<div class="page-heading">
    <div><h1>{{ $advert->title }}</h1><p class="muted">Объявление #{{ $advert->id }} · {{ $advert->category->fullName() }}</p></div>
    <x-status :status="$advert->status"/>
</div>
<div class="details-grid">
    <section class="panel detail-panel">
        <h2>Описание</h2>
        <p class="advert-price"><x-money :amount="$advert->price"/></p>
        <p class="advert-description">{{ $advert->body }}</p>
        <dl class="data-list">
            <dt>Просмотры</dt><dd>{{ number_format($advert->views, 0, '', ' ') }}</dd>
            <dt>Создано</dt><dd>{{ \App\Support\LocalTime::display($advert->created_at) }}</dd>
            <dt>Опубликовано</dt><dd>{{ \App\Support\LocalTime::display($advert->published_at) ?: '—' }}</dd>
        </dl>
        @if($photos->isNotEmpty())
            <h3>Фотографии</h3>
            <div class="photo-grid">
                @foreach($photos as $photo)
                    <a href="{{ asset($photo->path) }}" target="_blank" rel="noopener" data-photo>
                        <img src="{{ asset($photo->path) }}" alt="Фото объявления {{ $photos->firstItem() + $loop->index }}" loading="lazy">
                    </a>
                @endforeach
            </div>
            {{ $photos->onEachSide(1)->links() }}
            <dialog id="photo-dialog" class="photo-dialog"><form method="dialog"><button class="button" aria-label="Закрыть фото">Закрыть ×</button></form><img alt=""></dialog>
        @endif
    </section>
    <div class="detail-sidebar">
        <section class="panel detail-panel moderation-panel">
            <h2>Решение по объявлению</h2>
            @forelse($advert->status->transitions() as $target)
                @if($target === \App\Enums\AdvertStatus::Published && !$advert->permitsFreePublication())
                    <p class="notice warning">Объявление с нулевой ценой можно опубликовать в категории «Отдам даром» или её подкатегории.</p>
                @else
                    @if($target === \App\Enums\AdvertStatus::Declined)
                        <details class="decline-panel">
                            <summary class="button danger">Отклонить</summary>
                    @endif
                    <form class="stacked-form status-form" method="post" action="{{ route('adverts.status', $advert) }}">
                        @csrf
                        <input type="hidden" name="expected_status" value="{{ $advert->status->value }}">
                        <input type="hidden" name="status" value="{{ $target->value }}">
                        @if($target === \App\Enums\AdvertStatus::Declined)
                            <label for="reason">Причина отклонения</label>
                            <textarea id="reason" name="reason" maxlength="3000" rows="3" required
                                @if($advert->status === \App\Enums\AdvertStatus::Moderation) minlength="10" placeholder="Не менее 10 символов" @endif></textarea>
                        @endif
                        <button class="button {{ $target === \App\Enums\AdvertStatus::Published ? 'primary' : 'danger' }}" type="submit">
                            {{ $target === \App\Enums\AdvertStatus::Published ? 'Опубликовать' : 'Подтвердить отклонение' }}
                        </button>
                    </form>
                    @if($target === \App\Enums\AdvertStatus::Declined)
                        </details>
                    @endif
                @endif
            @empty<p class="muted">Доступных переходов нет.</p>@endforelse
            <a class="queue-return" href="{{ route('adverts.index', ['status' => [\App\Enums\AdvertStatus::Moderation->value]]) }}">К очереди модерации →</a>
        </section>
        <section class="panel detail-panel">
            <h2>Автор</h2>
            <a class="cell-link author-link" href="{{ route('users.show', $advert->author) }}">{{ $advert->author->name }}</a>
            <p class="muted">Пользователь #{{ $advert->author->id }}</p>
            <dl class="data-list">
                <dt>Телефон</dt><dd>{{ \App\Support\Phone::format($advert->author->phone) }}</dd>
                <dt>Email</dt><dd>{{ $advert->author->email }}</dd>
                @foreach(\App\Enums\AdvertStatus::cases() as $status)
                    <dt>{{ $status->label() }}</dt><dd>{{ $counts[$status->value] }}</dd>
                @endforeach
            </dl>
        </section>
    </div>
</div>
<section class="panel">
    <div class="panel-heading"><h2>Платные услуги</h2></div>
    @if($advert->status === \App\Enums\AdvertStatus::Published)
        <form class="service-form" method="post" action="{{ route('adverts.services.enable', $advert) }}">
            @csrf
            <label for="type">Тариф
                <select id="type" name="type">
                    @foreach(\App\Enums\ServiceType::cases() as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }} · {{ $type->tariff()['days'] }} дн. · {{ number_format((float) $type->tariff()['price'], 0, '', ' ') }} ₸</option>
                    @endforeach
                </select>
            </label>
            <button class="button primary" type="submit">Подключить</button>
        </form>
    @endif
    <div class="table-scroll"><table>
        <thead><tr><th scope="col">Тип</th><th scope="col">Начало</th><th scope="col">Окончание</th><th scope="col" class="number">Цена</th><th scope="col">Подключил</th><th scope="col">Состояние</th><th scope="col">Действия</th></tr></thead>
        <tbody>
        @forelse($services as $service)
            @php($state = $service->state($now))
            <tr>
                <td><span class="badge service-{{ $service->type->value }}">{{ $service->type->label() }}</span></td>
                <td class="nowrap">{{ \App\Support\LocalTime::display($service->starts_at) }}</td>
                <td class="nowrap">{{ \App\Support\LocalTime::display($service->ends_at) }}</td>
                <td class="number nowrap"><x-money :amount="$service->price"/></td>
                <td>{{ $service->activator->name }}</td>
                <td>
                    <span class="badge service-state-{{ $state }}">{{ ['active' => 'Активна', 'scheduled' => 'Запланирована', 'expired' => 'Истекла', 'disabled' => 'Отключена'][$state] }}</span>
                    @if($service->disabled_at)<small>{{ \App\Support\LocalTime::display($service->disabled_at) }} · {{ $service->disabler?->name }}</small>@endif
                </td>
                <td>@if(in_array($state, ['active', 'scheduled'], true))
                    <form method="post" action="{{ route('adverts.services.disable', [$advert, $service]) }}" data-confirm="Отключить услугу и запланированные продления этого типа?">
                        @csrf
                        <button class="text-button" type="submit">Отключить</button>
                    </form>
                @endif</td>
            </tr>
        @empty<tr><td colspan="7" class="empty">У этого объявления пока нет платных услуг.</td></tr>@endforelse
        </tbody>
    </table></div>
    {{ $services->onEachSide(1)->links() }}
</section>
<section class="panel">
    <div class="panel-heading"><h2>История статусов</h2></div>
    <div class="table-scroll"><table>
        <thead><tr><th scope="col">Дата</th><th scope="col">Модератор</th><th scope="col">Переход</th><th scope="col">Причина</th></tr></thead>
        <tbody>
        @forelse($history as $event)
            <tr><td class="nowrap muted">{{ \App\Support\LocalTime::display($event->created_at) }}</td><td>{{ $event->moderator->name }}</td>
                <td class="nowrap"><x-status :status="$event->from_status"/> → <x-status :status="$event->to_status"/></td><td>{{ $event->reason ?? '—' }}</td></tr>
        @empty<tr><td colspan="4" class="empty">Статус ещё не менялся.</td></tr>@endforelse
        </tbody>
    </table></div>
    {{ $history->onEachSide(1)->links() }}
</section>
@endsection
