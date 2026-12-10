@extends('layout')
@section('title', 'Вход')
@section('content')
<div class="login-grid">
    <aside class="login-banner">
        <span class="brand"><span class="brand-mark" aria-hidden="true"></span>Гик-барахолка</span>
    </aside>
    <section class="login-area" aria-labelledby="login-title">
        <div class="login-card">
            <div class="eyebrow">Панель модерации</div>
            <h1 id="login-title">Вход</h1>
            <p class="muted">Введите телефон или email и пароль.</p>
            @if($errors->any())
                <div class="notice error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form class="stacked-form" action="{{ route('login.store') }}" method="post">
                @csrf
                <label for="login">Телефон или email</label>
                <input id="login" name="login" value="{{ old('login') }}" placeholder="+7 (700) 000-00-01"
                       maxlength="255" autocomplete="username" required autofocus>
                <label for="password">Пароль</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="button primary" type="submit">Войти <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
</div>
@endsection
