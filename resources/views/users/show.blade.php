@extends('layout')
@section('title', $member->name)
@section('content')
<a class="back-link" href="{{ route('users.index') }}">← Пользователи</a>
<div class="page-heading"><div><h1>{{ $member->name }}</h1><p class="muted">Пользователь #{{ $member->id }}</p></div>
    <span class="badge role-{{ $member->role->value }}">{{ $member->role->label() }}</span>
</div>
<section class="panel detail-panel">
    <h2>Контактные данные</h2>
    <dl class="data-list">
        <dt>Телефон</dt><dd>{{ \App\Support\Phone::format($member->phone) }}</dd>
        <dt>Email</dt><dd>{{ $member->email }}</dd>
        <dt>Регистрация</dt><dd>{{ \App\Support\LocalTime::display($member->created_at) }}</dd>
    </dl>
</section>
<section class="panel">
    <div class="panel-heading"><h2>Объявления</h2>
        <div class="badges">@foreach(\App\Enums\AdvertStatus::cases() as $status)<x-status :status="$status"/> <strong>{{ $counts[$status->value] }}</strong>@endforeach</div>
    </div>
    <div class="table-scroll"><table>
        <thead><tr><th scope="col">ID</th><th scope="col">Название</th><th scope="col">Статус</th><th scope="col">Создано</th></tr></thead>
        <tbody>
        @forelse($adverts as $advert)
            <tr><td class="muted">{{ $advert->id }}</td><td><a class="cell-link" href="{{ route('adverts.show', $advert) }}">{{ $advert->title }}</a></td><td><x-status :status="$advert->status"/></td><td class="muted">{{ \App\Support\LocalTime::display($advert->created_at) }}</td></tr>
        @empty<tr><td colspan="4" class="empty">У пользователя пока нет объявлений.</td></tr>@endforelse
        </tbody>
    </table></div>
    {{ $adverts->onEachSide(1)->links() }}
</section>
@endsection
