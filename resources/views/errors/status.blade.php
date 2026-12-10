@extends('layout')
@section('title', 'Ошибка смены статуса')
@section('content')
<div class="page-heading"><div><h1>Статус не изменён</h1></div></div>
<section class="panel detail-panel form-panel">
    <div class="notice error" role="alert"><ul>@foreach($messages as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    <a class="button primary" href="{{ route('adverts.show', $advert) }}">Вернуться к объявлению</a>
</section>
@endsection
