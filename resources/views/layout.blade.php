<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Обзор') · Гик-барахолка</title>
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <script src="{{ asset('js/admin.js') }}" defer></script>
</head>
<body @class(['admin-shell' => auth()->check()])>
@auth
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"></span>Гик-барахолка</a>
            <nav class="main-nav" aria-label="Разделы панели">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif><i class="nav-icon icon-grid" aria-hidden="true"></i>Обзор</a>
                <a href="{{ route('adverts.index') }}" @if(request()->routeIs('adverts.*')) aria-current="page" @endif><i class="nav-icon icon-list" aria-hidden="true"></i>Объявления <span class="nav-count">{{ $moderationCount }}</span></a>
                <a href="{{ route('categories.index') }}" @if(request()->routeIs('categories.*')) aria-current="page" @endif><i class="nav-icon icon-stack" aria-hidden="true"></i>Категории</a>
                <a href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif><i class="nav-icon icon-user" aria-hidden="true"></i>Пользователи</a>
            </nav>
            <div class="profile">
                <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                <span class="profile-name">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="button button-header">Выйти</button>
                </form>
            </div>
        </div>
    </header>
@endauth
<main id="main" class="@auth shell main-content @endauth">
    @if(session('success'))
        <div class="notice success" role="status">{{ session('success') }}</div>
    @endif
    @auth
        @if($errors->any())
            <div class="notice error" role="alert">
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
    @endauth
    @yield('content')
</main>
</body>
</html>
