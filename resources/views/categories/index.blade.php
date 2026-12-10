@extends('layout')
@section('title', 'Категории')
@section('content')
<div class="page-heading">
    <div><h1>Категории</h1><p class="muted">{{ $categories->total() }} в каталоге</p></div>
    <a class="button primary" href="{{ route('categories.create') }}"><span aria-hidden="true">＋</span> Добавить категорию</a>
</div>
<section class="panel">
    <div class="table-scroll">
        <table>
            <thead><tr><th scope="col">ID</th><th scope="col">Название</th><th scope="col">Slug</th><th scope="col" class="number">Опубликовано</th><th scope="col" class="number">Всего</th><th scope="col" class="actions-cell">Действия</th></tr></thead>
            <tbody>
            @forelse($categories as $category)
                <tr @class(['category-root' => !$category->parent_id])>
                    <td class="muted">{{ $category->id }}</td>
                    <td @class(['child-category' => $category->parent_id])>
                        @if($category->parent_id)<span class="muted" aria-hidden="true">↳</span>@endif
                        <a class="cell-link" href="{{ route('categories.edit', $category) }}">{{ $category->name }}</a>
                        @if($category->parent_id && $loop->first)<small>{{ $category->parent_name }}</small>@endif
                    </td>
                    <td><code>{{ $category->slug }}</code></td>
                    <td class="number">{{ $category->published_count }}</td>
                    <td class="number">{{ $category->advert_count }}</td>
                    <td class="actions-cell">
                        <a class="text-button" href="{{ route('categories.edit', $category) }}">Изменить</a>
                    </td>
                </tr>
            @empty<tr><td colspan="6" class="empty">Категорий пока нет.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    {{ $categories->onEachSide(1)->links() }}
</section>
@endsection
