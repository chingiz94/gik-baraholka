@extends('layout')
@section('title', $category->exists ? 'Редактирование категории' : 'Новая категория')
@section('content')
<a class="back-link" href="{{ route('categories.index') }}">← Категории</a>
<div class="page-heading"><div><h1>{{ $category->exists ? $category->name : 'Новая категория' }}</h1>
    @if($category->exists)<p class="muted">ID {{ $category->id }} · <code>{{ $category->slug }}</code></p>@endif
</div></div>
<section class="panel form-panel">
    <form class="stacked-form" method="post" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
        @csrf
        @if($category->exists) @method('PATCH') @endif
        <label for="name">Название</label>
        <input id="name" name="name" maxlength="120" required value="{{ old('name', $category->name) }}">
        <label for="parent_id">Родительская категория</label>
        <select id="parent_id" name="parent_id">
            <option value="">Корневая категория</option>
            @foreach($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
        <div class="form-actions"><button type="submit" class="button primary">Сохранить</button><a class="button" href="{{ route('categories.index') }}">Отмена</a></div>
    </form>
</section>
@if($category->exists)
<section class="panel form-panel">
    <h2>Удаление категории</h2>
    <p class="muted">Удалить можно категорию без подкатегорий и объявлений.</p>
    <form method="post" action="{{ route('categories.destroy', $category) }}" data-confirm="Удалить категорию «{{ $category->name }}»?">
        @csrf
        @method('DELETE')
        <button type="submit" class="button danger">Удалить категорию</button>
    </form>
</section>
@endif
@endsection
