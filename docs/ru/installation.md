# Руководство по установке ObiCRM

Это руководство поможет вам установить и настроить CRM-систему ObiCRM на вашем сервере.

## Требования к серверу

Перед началом установки убедитесь, что ваш сервер соответствует следующим требованиям:

- **PHP 8.3+**
- **MySQL 8.0+** или **MariaDB 10.6+**
- **Веб-сервер** (Nginx, Apache)
- **Composer** (менеджер зависимостей для PHP)
- **Git** (система контроля версий)

## 1. Клонирование репозитория

Сначала подключитесь к вашему серверу по SSH и выполните команду, чтобы склонировать репозиторий проекта из GitHub:

```bash
git clone https://github.com/Andreies2/obicrm.git
cd obicrm
```

## 2. Установка зависимостей

Установите все необходимые PHP-зависимости с помощью Composer:

```bash
composer install --no-dev
```

## 3. Настройка окружения

Создайте файл `.env` из примера `.env.example` и сгенерируйте ключ приложения:

```bash
cp .env.example .env
php artisan key:generate
```

Теперь откройте файл `.env` в текстовом редакторе и настройте подключение к базе данных:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=obicrm
DB_USERNAME=obicrm_user
DB_PASSWORD=your_strong_password
```

Обязательно замените `obicrm_user` и `your_strong_password` на ваши реальные данные. База данных `obicrm` должна быть предварительно создана.

Также рекомендуется настроить следующие параметры:

```dotenv
APP_NAME="ObiCRM"
APP_URL=https://your-domain.com
APP_TIMEZONE=Asia/Yekaterinburg
```

## 4. Миграции базы данных и создание пользователя

Выполните миграции, чтобы создать все необходимые таблицы в базе данных:

```bash
php artisan migrate --seed
```

После этого вы можете создать первого пользователя (администратора) с помощью команды:

```bash
php artisan make:filament-user
```

Следуйте инструкциям в консоли, чтобы задать имя, email и пароль для администратора.

## 5. Настройка веб-сервера (Nginx)

Для корректной работы системы необходимо настроить веб-сервер. Вот пример конфигурации для Nginx:

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/obicrm/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-XSS-Protection "1; mode=block";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_index index.php;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Не забудьте заменить `your-domain.com` и путь к сокету PHP-FPM (`php8.3-fpm.sock`) на ваши значения. После сохранения конфигурации перезапустите Nginx.

## 6. Настройка планировщика задач (Cron)

Для выполнения фоновых задач, таких как автоматические обновления, биллинг и отправка уведомлений, необходимо добавить следующую запись в Cron:

```bash
* * * * * cd /var/www/obicrm && php artisan schedule:run >> /dev/null 2>&1
```

Эта команда будет запускать планировщик Laravel каждую минуту.

## 7. Права доступа

Убедитесь, что веб-сервер имеет права на запись в директории `storage` и `bootstrap/cache`:

```bash
chown -R www-data:www-data /var/www/obicrm
chmod -R 775 /var/www/obicrm/storage
chmod -R 775 /var/www/obicrm/bootstrap/cache
```

## Установка завершена!

Теперь вы можете открыть ваш сайт в браузере и войти в панель администратора, используя учетные данные, созданные на шаге 4.
