<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>

        @fonts

        <!-- Styles / Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] flex p-6 lg:p-8 items-center lg:justify-center min-h-screen flex-col">
        <header class="w-full lg:max-w-4xl max-w-[335px] text-sm mb-6 not-has-[nav]:hidden">
            @if (Route::has('login'))
            @endif
        </header>
        <div class="flex items-center justify-center w-full transition-opacity opacity-100 duration-750 lg:grow starting:opacity-0">
        </div>

        @if (Route::has('login'))
            <div class="h-14.5 hidden lg:block"></div>
        @endif

        <x-update-banner />
        <x-update-loader />

    </body>

    @auth
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const updateBanner = document.getElementById('update-banner');
            const updateBannerText = document.getElementById('update-banner-text');
            const updateNowBtn = document.getElementById('update-now-btn');
            const updateLaterBtn = document.getElementById('update-later-btn');
            const updateLoader = document.getElementById('update-loader');

            function checkForUpdates() {
                fetch('{{ route("update.check") }}')
                    .then(response => response.json())
                    .then(data => {
                        if (data.update_available) {
                            updateBannerText.innerHTML = `<p class="font-bold">Доступно обновление до версии ${data.latest_version}!</p><p>Сейчас установлена версия ${data.current_version}.</p>`;
                            updateBanner.style.display = 'block';
                        }
                    })
                    .catch(error => console.error('Error checking for updates:', error));
            }

            setInterval(checkForUpdates, 600000); // 10 minutes
            checkForUpdates();

            updateNowBtn.addEventListener('click', function () {
                updateBanner.style.display = 'none';
                updateLoader.style.display = 'block';

                fetch('{{ route("update.run") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message || 'Процесс обновления завершен! Страница будет перезагружена.');
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Error starting update:', error);
                    alert('Не удалось запустить процесс обновления. Страница будет перезагружена.');
                    window.location.reload();
                });
            });

            updateLaterBtn.addEventListener('click', function () {
                updateBanner.style.display = 'none';
            });
        });
    </script>
    @endauth
</html>
