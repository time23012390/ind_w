# RPG Clicker (PHP + PostgreSQL + Twig)

## Запуск
1. Создать БД и применить схему:
   ```
   psql -U postgres -c "CREATE DATABASE game_database;"
   psql -U postgres -d game_database -f database/schema.sql
   ```
2. Параметры подключения — переменные окружения `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`
   (по умолчанию: localhost:5432, game_database, postgres / mysecretpassword).
3. Нужны PHP ≥ 8.1 с расширением `pdo_pgsql`.
4. `php -S localhost:8000 -t public`

Администратор по умолчанию: `admin@example.com` / `Admin12345` (сразу смените пароль).

Восстановление пароля: без почтового сервера ссылка пишется в лог PHP (`error_log`).
