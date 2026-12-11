@extends('layout')
@section('title', 'Объявления')
@section('content')
<div class="page-heading">
    <div><h1>Объявления</h1><p class="muted">Найдено · {{ $adverts->total() }}</p></div>
    <a class="button" href="{{ route('adverts.export', $filters) }}"><span aria-hidden="true">↓</span> Экспорт CSV</a>
</div>
@php
    $selectedStatuses = $filters['status'] ?? [];
    $commonFilters = \Illuminate\Support\Arr::except($filters, ['status']);
    $advancedOpen = collect(['category', 'price_from', 'price_to', 'date_from', 'date_to', 'active'])
        ->contains(fn ($key) => isset($filters[$key]) && $filters[$key] !== '')
        || ($filters['sort'] ?? 'created_desc') !== 'created_desc'
        || count($selectedStatuses) > 1;
@endphp
<nav class="status-tabs" aria-label="Статусы объявлений">
    <a href="{{ route('adverts.index', $commonFilters) }}" @if($selectedStatuses === []) aria-current="page" @endif>Все</a>
    @foreach(\App\Enums\AdvertStatus::cases() as $status)
        <a href="{{ route('adverts.index', $commonFilters + ['status' => [$status->value]]) }}"
           @if($selectedStatuses === [$status->value]) aria-current="page" @endif>{{ $status->label() }}</a>
    @endforeach
</nav>
<form class="panel filter-panel advert-filters" method="get" action="{{ route('adverts.index') }}">
    <div class="search-bar">
        <label class="search-field"><span class="sr-only">Поиск</span><input name="q" maxlength="255" value="{{ $filters['q'] ?? '' }}" placeholder="Поиск по объявлениям"></label>
        <button class="button primary" type="submit">Найти</button>
    </div>
    <details class="advanced-filters" @if($advancedOpen) open @endif>
        <summary>Фильтры и сортировка</summary>
        <div class="filter-grid">
            <label>Категория<select name="category">
                <option value="">Все категории</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>
                        {{ $category->parent_id ? $category->parent_name.' / ' : '' }}{{ $category->name }}
                    </option>
                @endforeach
            </select></label>
            <label>Сортировка
                <select name="sort">
                    @foreach([
                        'created_desc' => 'Сначала новые', 'created_asc' => 'Сначала старые',
                        'price_asc' => 'Цена по возрастанию', 'price_desc' => 'Цена по убыванию',
                        'views_desc' => 'Больше просмотров', 'views_asc' => 'Меньше просмотров'
                    ] as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['sort'] ?? 'created_desc') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Цена от, ₸<input type="number" name="price_from" min="0" max="99999999.99" step="0.01" value="{{ $filters['price_from'] ?? '' }}" placeholder="0"></label>
            <label>Цена до, ₸<input type="number" name="price_to" min="0" max="99999999.99" step="0.01" value="{{ $filters['price_to'] ?? '' }}" placeholder="Любая"></label>
            <label>Дата создания от<input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
            <label>Дата создания до<input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
        </div>
        <div class="filter-footer">
            <fieldset>
                <legend>Статусы</legend>
                <div class="checks">
                    @foreach(\App\Enums\AdvertStatus::cases() as $status)
                        <label class="checkbox"><input type="checkbox" name="status[]" value="{{ $status->value }}" @checked(in_array($status->value, $filters['status'] ?? [], true))>{{ $status->label() }}</label>
                    @endforeach
                </div>
            </fieldset>
            <label class="checkbox active-check"><input type="checkbox" name="active" value="1" @checked($filters['active'] ?? false)> Только с активными услугами</label>
            <div class="form-actions"><button class="button primary" type="submit">Применить</button></div>
        </div>
    </details>
    @if($selectedStatuses || $advancedOpen || !empty($filters['q']))<a class="clear-filters" href="{{ route('adverts.index') }}">Сбросить фильтры</a>@endif
</form>
<section class="panel">
    <div class="table-scroll"><table class="adverts-table">
        <thead><tr>
            <th scope="col">ID</th><th scope="col">Фото</th><th scope="col">Объявление</th><th scope="col">Категория</th>
            <th scope="col" class="number">Цена</th><th scope="col">Автор</th><th scope="col">Статус</th>
            <th scope="col" class="number">Просмотры</th><th scope="col">Создано</th><th scope="col">Услуги</th>
        </tr></thead>
        <tbody>
        @forelse($adverts as $advert)
            <tr>
                <td class="muted">{{ $advert->id }}</td>
                <td>@if($advert->firstPhoto)
                    <img class="thumbnail" src="{{ asset($advert->firstPhoto->path) }}" width="44" height="44" alt="" loading="lazy">
                @else<span class="thumbnail-placeholder" aria-label="Фото отсутствует">—</span>@endif</td>
                <td><a class="cell-link advert-link" href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a></td>
                <td>{{ $advert->category_name }}</td>
                <td class="number nowrap"><x-money :amount="$advert->price"/></td>
                <td><a href="{{ route('users.show', $advert->user_id) }}">{{ $advert->author_name }}</a></td>
                <td><x-status :status="$advert->status"/></td>
                <td class="number">{{ number_format($advert->views, 0, '', ' ') }}</td>
                <td class="muted">{{ \App\Support\LocalTime::display($advert->created_at) }}</td>
                <td><div class="badges">
                    @forelse($advert->services as $service)
                        <span class="badge service-{{ $service->type->value }}">{{ $service->type->label() }}</span>
                    @empty<span class="muted">—</span>@endforelse
                </div></td>
            </tr>
        @empty<tr><td colspan="10" class="empty">Объявления не найдены.</td></tr>@endforelse
        </tbody>
    </table></div>
    {{ $adverts->onEachSide(1)->links() }}
</section>
@endsection
