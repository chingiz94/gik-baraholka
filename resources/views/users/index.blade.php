@extends('layout')
@section('title', 'Пользователи')
@section('content')
<div class="page-heading"><div><h1>Пользователи</h1><p class="muted">Найдено · {{ $users->total() }}</p></div></div>
<form class="panel filter-panel compact-filters" method="get" action="{{ route('users.index') }}">
    <label>Точный поиск<input name="q" maxlength="255" value="{{ $filters['q'] ?? '' }}" placeholder="ID, телефон или email"></label>
    <label>Сортировка
        <select name="sort">
            @foreach(['recent' => 'Сначала новые', 'published_desc' => 'Больше опубликованных', 'published_asc' => 'Меньше опубликованных'] as $value => $name)
                <option value="{{ $value }}" @selected(($filters['sort'] ?? 'recent') === $value)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <div class="form-actions"><button class="button primary" type="submit">Найти</button><a class="button quiet" href="{{ route('users.index') }}">Сбросить</a></div>
</form>
<section class="panel">
    <div class="table-scroll"><table>
        <thead><tr><th scope="col">ID</th><th scope="col">Имя</th><th scope="col">Телефон</th><th scope="col">Email</th><th scope="col">Роль</th><th scope="col" class="number">Опубликовано</th><th scope="col">Регистрация</th></tr></thead>
        <tbody>
        @forelse($users as $member)
            <tr>
                <td class="muted">{{ $member->id }}</td>
                <td><a class="cell-link" href="{{ route('users.show', $member) }}">{{ $member->name }}</a></td>
                <td class="nowrap">{{ \App\Support\Phone::format($member->phone) }}</td>
                <td>{{ $member->email }}</td>
                <td><span class="badge role-{{ $member->role->value }}">{{ $member->role->label() }}</span></td>
                <td class="number">{{ $member->published_count }}</td>
                <td class="nowrap muted">{{ \App\Support\LocalTime::display($member->created_at) }}</td>
            </tr>
        @empty<tr><td class="empty" colspan="7">Пользователи не найдены.</td></tr>@endforelse
        </tbody>
    </table></div>
    {{ $users->onEachSide(1)->links() }}
</section>
@endsection
