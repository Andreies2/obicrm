<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Мое Laravel Приложение')</title>
    <style>
        body { font-family: sans-serif; margin: 0; background-color: #f8fafc; color: #1a202c; }
        .navbar { background: white; padding: 0 2rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; height: 60px; }
        .navbar a { color: #1a202c; text-decoration: none; padding: 1rem; }
        .navbar-brand { font-weight: bold; font-size: 1.25rem; }
        .navbar-nav { display: flex; align-items: center; }
        .navbar-nav form { margin: 0; }
        .navbar-nav .nav-item { display: flex; align-items: center; }
        .navbar-nav .nav-link { background: none; border: none; cursor: pointer; font-size: 1rem; }
        .container { padding: 2rem; }
        .content { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        /* Стили для кнопок, форм и т.д. из предыдущих шагов */
        .btn { display: inline-block; padding: 0.75rem 1.5rem; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; text-align: center; font-size: 1rem; text-decoration: none; }
        .form-group { margin-bottom: 1rem; }
        label { display: block; margin-bottom: 0.5rem; }
        input[type='text'], input[type='email'], input[type='password'] { width: 100%; padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .alert { background-color: #f8d7da; color: #721c24; padding: 0.75rem; border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a class="navbar-brand" href="{{ url('/') }}">
            Laravel App
        </a>
        <div class="navbar-nav">
            @guest
                <div class="nav-item">
                    <a class="nav-link" href="{{ route('login') }}">Войти</a>
                </div>
                <div class="nav-item">
                    <a class="nav-link" href="{{ route('register') }}">Регистрация</a>
                </div>
            @else
                <div class="nav-item">
                    <span style="padding: 1rem;">Добро пожаловать, {{ Auth::user()->name }}</span>
                </div>
                <div class="nav-item">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link">Выйти</button>
                    </form>
                </div>
            @endguest
        </div>
    </nav>

    <main class="container">
        @yield('content')
    </main>

</body>
</html>
