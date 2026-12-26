@extends('layouts.app')

@section('title', 'Главная страница')

@section('content')
<div class="content">
    @auth
        <h1>Добро пожаловать, {{ Auth::user()->name }}!</h1>
        <p>Вы успешно вошли в систему. Это ваша главная страница.</p>
    @else
        <h1>Главный элемент</h1>
        <p>Вы не авторизованы. Пожалуйста, <a href="{{ route('login') }}">войдите</a> или <a href="{{ route('register') }}">зарегистрируйтесь</a>, чтобы продолжить.</p>
    @endauth
</div>
@endsection
