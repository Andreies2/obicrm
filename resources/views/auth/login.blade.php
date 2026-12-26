@extends('layouts.app')

@section('title', 'Вход')

@section('content')
<div style="width: 400px; margin: auto;">
    <div class="content">
        <h2 style="text-align: center; margin-bottom: 1.5rem;">Вход в аккаунт</h2>

        @if ($errors->any())
            <div class="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <input id="password" type="password" name="password" required>
            </div>

            <div class="form-group">
                <button type="submit" class="btn" style="width: 100%;">
                    Войти
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
