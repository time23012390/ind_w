# RPG Clicker — индивидуальная работа по серверной веб-разработке

Веб-приложение на PHP (MVC-подобная архитектура, PostgreSQL, шаблонизатор Twig): браузерная RPG-игра с рейтингом игроков, каталогом предметов и административной панелью.

**Репозиторий:** //ссылку

## Содержание

1. [Запуск проекта](#запуск-проекта)
2. [Описание лабораторной работы](#описание-лабораторной-работы)
3. [Документация проекта](#документация-проекта)
   - [Структура проекта](#структура-проекта)
   - [Функциональные возможности](#функциональные-возможности)
   - [Сценарии взаимодействия](#сценарии-взаимодействия)
   - [Структура базы данных](#структура-базы-данных)
   - [Безопасность](#безопасность)
4. [Примеры использования](#примеры-использования)
5. [Ответы на контрольные вопросы](#ответы-на-контрольные-вопросы)
6. [Список источников](#список-использованных-источников)

## Запуск проекта

Требования: PHP ≥ 8.1 с расширением `pdo_pgsql`, PostgreSQL ≥ 13 (с расширением `pgcrypto`). Зависимости Composer (Twig) лежат в `vendor/`.

```bash
# 1. База данных и тестовые данные
psql -U postgres -c "CREATE DATABASE game_database;"
psql -U postgres -d game_database -f database/schema.sql

# 2. (необязательно) параметры подключения; значения по умолчанию указаны справа
export DB_HOST=localhost DB_PORT=5432 DB_NAME=game_database
export DB_USER=postgres DB_PASSWORD=mysecretpassword

# 3. Запуск встроенного сервера
php -S localhost:8000 -t public
```

Откройте <http://localhost:8000>.

| Учётная запись | Логин (email) | Пароль | Пароль панели администратора |
|---|---|---|---|
| Администратор по умолчанию | `admin@example.com` | `Admin12345` | `AdminPanel123` |

Пароли по умолчанию необходимо сменить перед публикацией. Если почтовый сервер не настроен, ссылка восстановления пароля записывается в `error_log` PHP.

## Описание лабораторной работы

**Задача.** Разработать веб-приложение средней сложности с серверной логикой: аутентификация и роли, общедоступный раздел с данными из БД, две формы (создание ресурса, поиск), защищённый раздел администратора, модульная архитектура и защита от типовых атак.

**Цель.** Закрепить навыки серверной разработки на PHP: работа с БД через PDO, сессии, хеширование паролей, валидация и защита данных, шаблонизация, проектирование модульной архитектуры.

**Этапы.** Анализ требований → проектирование схемы БД и структуры модулей → реализация аутентификации → публичный раздел и поиск → форма создания ресурса и админ-панель → защита (CSRF, XSS, SQL-инъекции, роли, второй пароль) → тестирование.

## Документация проекта

### Структура проекта

```
public/        точки входа (index.php, login.php, admin.php …) и css/
app/
  Controllers/ Auth, Game, Inventory, Admin, Public — обработка запросов
  Validators/  UserValidator, ItemValidator
  Views/       шаблоны Twig (layouts, auth, admin, game, public, errors)
  classes/
    Database.php  подключение PDO
    Services/     AuthService, RegistrationService, BattleService — бизнес-логика
    Repositories/ Users, Characters, Enemies, Items, Inventory, Leaderboard, Boss — SQL (PDO)
    Security/     Csrf
config/        настройки Twig
database/      schema.sql (схема и тестовые данные)
bootstrap.php  автозагрузка, создание объектов и внедрение зависимостей
session.php    безопасный запуск сессии
```

Архитектура: **Model (Repositories/Services) — View (Twig) — Controller**. Контроллеры не содержат SQL, репозитории не знают о HTTP, шаблоны не содержат бизнес-логики.

### Функциональные возможности

**Общедоступная часть (без входа)**
- Главная страница: рейтинг лучших игроков, бестиарий (противники), каталог предметов — все данные берутся из БД.
- Форма поиска предметов по названию, типу и редкости (GET-форма).
- Страница рейтинга игроков.
- Регистрация, вход, восстановление пароля по ссылке из письма.

**Игрок (после входа)**
- Бой с противниками, получение золота, опыта и предметов, повышение уровня.
- Инвентарь: экипировка, снятие и удаление предметов; бонусы экипировки увеличивают урон.
- Улучшение атаки/защиты за 50 золота.

**Администратор** (роль `admin` + дополнительный пароль панели)
1. Просмотр списка предметов и поиск по ним.
2. Добавление предмета (форма из 5 полей: название, тип, бонус, редкость, описание).
3. Редактирование предмета.
4. Удаление предмета.
5. Создание новых администраторов.
6. Просмотр списка пользователей.
7. Удаление пользователей (кроме собственной учётной записи).

### Сценарии взаимодействия

1. **Регистрация и вход.** Гость открывает `/register.php`, вводит имя, email, пароль → данные проверяются в браузере и на сервере → пользователь и персонаж создаются в одной транзакции → перенаправление на `/login.php` → после входа открывается `/game.php`.
2. **Игра.** Игрок нажимает «Атаковать» → сервер считает урон (атака − защита + бонус экипировки) → при победе начисляются золото, опыт и случайный предмет → кнопка «Следующий противник».
3. **Гость ищет предмет.** На главной заполняет форму поиска → сервер выполняет параметризованный запрос → отображается таблица результатов.
4. **Восстановление пароля.** `/forgot_password.php` → ввод email → генерируется случайный токен (в БД хранится только его SHA-256), ссылка действует 1 час → переход по ссылке → ввод нового пароля → токен удаляется.
5. **Работа администратора.** Вход обычным паролем → при переходе в `/admin.php` перенаправление на `/admin_auth.php` → ввод пароля панели (доступ на 30 минут, 5 неверных попыток блокируют ввод на 5 минут) → управление предметами и пользователями.
6. **Попытка обхода.** Игрок, открывший `/admin.php`, получает ошибку 403; неавторизованный — перенаправление на страницу входа.

### Структура базы данных

СУБД PostgreSQL. Полный скрипт — `database/schema.sql`.

| Таблица | Поля | Назначение |
|---|---|---|
| `users` | id, username, email (UNIQUE), password_hash, role (`player`/`admin`), admin_password_hash, created_at | Учётные записи |
| `characters` | id, user_id (UNIQUE, FK→users), level, gold, xp, max_xp, hp, max_hp, attack, defense | Персонаж игрока |
| `enemies` | id, name, description, max_hp, attack, defense, gold_reward, xp_reward | Противники |
| `bosses` | id, name, hp, reward_gold, reward_xp | Боссы |
| `items` | id, name, type, stat_bonus, rarity, description | Каталог предметов |
| `inventory` | id, user_id (FK→users), item_id (FK→items), is_equipped | Предметы игроков |
| `password_resets` | id, user_id (FK→users), token_hash (UNIQUE), expires_at | Токены восстановления пароля |

Связи: `users 1—1 characters`, `users 1—N inventory N—1 items`, `users 1—N password_resets`. Внешние ключи имеют `ON DELETE CASCADE`.

### Безопасность

| Угроза | Защита |
|---|---|
| Хранение паролей | `password_hash()` / `password_verify()` (bcrypt), в БД только хеши |
| SQL-инъекции | PDO, подготовленные запросы с именованными параметрами |
| XSS | автоэкранирование Twig, серверная валидация входных данных |
| CSRF | одноразовый токен в каждой POST-форме (`Csrf`) |
| Фиксация сессии | `session_regenerate_id(true)` при входе и при подтверждении админ-доступа; cookie `HttpOnly`, `SameSite=Lax` |
| Обход авторизации | проверка роли по данным из БД на каждом запросе, второй пароль панели |
| Подбор пароля админки | лимит 5 попыток и блокировка на 5 минут |
| Утечка о существовании email | одинаковое сообщение при запросе восстановления пароля |

## Примеры использования

Хеширование пароля при создании пользователя (`UserRepository`):

```php
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $this->db->prepare(
    "INSERT INTO users (username, email, password_hash, role)
     VALUES (:username, :email, :password_hash, :role) RETURNING id"
);
$stmt->execute(['username' => $username, 'email' => $email,
                'password_hash' => $passwordHash, 'role' => $role]);
```

Защита админ-страниц (`AdminController::checkAccess`):

```php
if (!$this->isAdmin()) { http_response_code(403); /* … */ return false; }
if (($_SESSION['admin_verified_until'] ?? 0) < time()) {
    header('Location: /admin_auth.php', true, 303);
    exit;
}
```

Форма с CSRF-токеном (Twig):

```twig
<form method="POST" action="/admin_items.php">
    <input type="hidden" name="csrf_token" value="{{ csrf_token }}">
    ...
</form>
```

*Скриншоты:* добавьте в папку `docs/screenshots/` и подключите так: `![Главная](docs/screenshots/home.png)` — главная страница, регистрация, игра, админ-панель, форма предмета.

## Список использованных источников

1. PHP Manual — <https://www.php.net/manual/ru/>
2. PHP: Password Hashing — <https://www.php.net/manual/ru/book.password.php>
3. PHP: PDO — <https://www.php.net/manual/ru/book.pdo.php>
4. PHP: Sessions — <https://www.php.net/manual/ru/book.session.php>
5. Twig Documentation — <https://twig.symfony.com/doc/3.x/>
6. PostgreSQL Documentation — <https://www.postgresql.org/docs/>
7. OWASP Cheat Sheet Series — <https://cheatsheetseries.owasp.org/>
8. MDN Web Docs: HTML form validation — <https://developer.mozilla.org/ru/docs/Learn/Forms/Form_validation>