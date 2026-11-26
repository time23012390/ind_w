<?php

/**
 * Контроллер панели администратора: повторная проверка пароля, управление пользователями и предметами.
 */
class AdminController
{
    /**
     * Сервис аутентификации и текущего пользователя.
     *
     * @var AuthService
     */
    private AuthService $auth;
    /**
     * Репозиторий предметов.
     *
     * @var ItemRepository
     */
    private ItemRepository $items;
    /**
     * Валидатор данных предмета.
     *
     * @var ItemValidator
     */
    private ItemValidator $validator;
    /**
     * Шаблонизатор Twig.
     *
     * @var \Twig\Environment
     */
    private \Twig\Environment $twig;
    /**
     * Репозиторий пользователей (опционально).
     *
     * @var UserRepository|null
     */
    private ?UserRepository $users;

    /**
     * Создаёт экземпляр контроллера панели администратора.
     *
     * @param AuthService $auth Сервис аутентификации и текущего пользователя.
     * @param ItemRepository $items Репозиторий предметов.
     * @param ItemValidator $validator Валидатор данных предмета.
     * @param \Twig\Environment $twig Шаблонизатор Twig.
     * @param UserRepository|null $users Репозиторий пользователей.
     */
    public function __construct(AuthService $auth, ItemRepository $items, ItemValidator $validator, \Twig\Environment $twig, ?UserRepository $users = null)
    {
        $this->auth = $auth;
        $this->items = $items;
        $this->validator = $validator;
        $this->twig = $twig;
        $this->users = $users;
    }

    /**
     * Проверяет, авторизован ли текущий пользователь и имеет ли он роль администратора.
     *
     * @return bool
     */
    private function isAdmin(): bool 
    {
        if(!$this->auth->isAuthenticated()) {
            return false;
        }

        $user = $this->auth->getCurrentUser();

        return $user !== false && isset($user['role']) && $user['role'] === 'admin';
    }

    /**
     * Проверяет права администратора и актуальность второго фактора (пароля админки).
     *
     * @return bool Возвращает true, если доступ разрешён и отрендерена страница не требуется.
     */
    private function checkAccess(): bool 
    {
        if (!$this->auth->isAuthenticated()) {
            header('Location: /login.php', true, 303);
            exit;
        }

        if (!$this->isAdmin()) {
            http_response_code(403);
            echo $this->twig->render('errors/403.twig');
            return false;
        }

        if (($_SESSION['admin_verified_until'] ?? 0) < time()) {
            header('Location: /admin_auth.php', true, 303);
            exit;
        }

        return true;
    }

    /**
     * Обрабатывает ввод дополнительного пароля администратора для разблокировки админки на 30 минут.
     *
     * @return void
     */
    public function auth(): void
    {
        if (!$this->auth->isAuthenticated()) {
            header('Location: /login.php', true, 303);
            exit;
        }

        if (!$this->isAdmin()) {
            http_response_code(403);
            echo $this->twig->render('errors/403.twig');
            return;
        }

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            $password = $_POST['admin_password'] ?? '';
            $attempts = $_SESSION['admin_attempts'] ?? ['count' => 0, 'until' => 0];

            if (!is_string($token) || !Csrf::validateToken($token)) {
                $errors[] = 'Недействительный CSRF-токен.';
            } elseif ($attempts['until'] > time()) {
                $errors[] = 'Слишком много попыток. Повторите через несколько минут.';
            } elseif (!is_string($password) || !$this->users->verifyAdminPassword((int) $_SESSION['user']['id'], $password)) {
                $attempts['count']++;

                if ($attempts['count'] >= 5) {
                    $attempts = ['count' => 0, 'until' => time() + 300];
                }

                $_SESSION['admin_attempts'] = $attempts;
                $errors[] = 'Неверный пароль администратора.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['admin_attempts']);
                $_SESSION['admin_verified_until'] = time() + 1800;

                header('Location: /admin.php', true, 303);
                exit;
            }
        }

        echo $this->twig->render('admin/auth.twig', [
            'errors' => $errors,
            'csrf_token' => Csrf::generateToken()
        ]);
    }

    /**
     * Отображает главную страницу панели администратора.
     *
     * @return void
     */
    public function index(): void 
    {
        if (!$this->checkAccess()) {
            return;
        }

        $user = $this->auth->getCurrentUser();

        echo $this->twig->render('admin/index.twig', [
            'user' => $user
        ]);
    }

    /**
     * Отображает список пользователей, создаёт новых администраторов и удаляет пользователей.
     *
     * @return void
     */
    public function users(): void
    {
        if (!$this->checkAccess()) {
            return;
        }

        $errors = [];
        $message = null;
        $old = ['username' => '', 'email' => ''];
        $current = $this->auth->getCurrentUser();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';

            if (!is_string($token) || !Csrf::validateToken($token)) {
                $errors[] = 'Недействительный CSRF-токен.';
            } else {
                $action = $_POST['action'] ?? '';

                try {
                    if ($action === 'create_admin') {
                        $username = $_POST['username'] ?? '';
                        $email = $_POST['email'] ?? '';
                        $password = $_POST['password'] ?? '';
                        $adminPassword = $_POST['admin_password'] ?? '';

                        if (!is_string($username) || !is_string($email) || !is_string($password) || !is_string($adminPassword)) {
                            $errors[] = 'Некорректные данные.';
                        } else {
                            $old = ['username' => $username, 'email' => $email];
                            $result = $this->auth->registerAdmin($username, $email, $password, $adminPassword);

                            if ($result['success']) {
                                header('Location: /admin_users.php?created=1', true, 303);
                                exit;
                            }

                            $errors = $result['errors'];
                        }
                    } elseif ($action === 'delete') {
                        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

                        if ($id === false || $id <= 0) {
                            $errors[] = 'Некорректный идентификатор пользователя.';
                        } elseif ($id === (int) $current['id']) {
                            $errors[] = 'Нельзя удалить собственную учётную запись.';
                        } elseif (!$this->users->delete($id)) {
                            $errors[] = 'Пользователь не найден.';
                        } else {
                            header('Location: /admin_users.php?deleted=1', true, 303);
                            exit;
                        }
                    } else {
                        $errors[] = 'Неизвестное действие.';
                    }
                } catch (\Throwable $e) {
                    error_log($e->getMessage());
                    $errors[] = 'Не удалось выполнить операцию.';
                }
            }
        }

        if (isset($_GET['created'])) {
            $message = 'Администратор создан.';
        } elseif (isset($_GET['deleted'])) {
            $message = 'Пользователь удалён.';
        }

        echo $this->twig->render('admin/users.twig', [
            'users' => $this->users->getAll(),
            'current_id' => (int) $current['id'],
            'old' => $old,
            'errors' => $errors,
            'message' => $message,
            'csrf_token' => Csrf::generateToken()
        ]);
    }

    /**
     * Управляет каталогом предметов: поиск/фильтрация, создание, редактирование и удаление.
     *
     * @return void
     */
    public function items(): void 
    {
        if (!$this->checkAccess()) {
            return;
        }

        $errors = [];
        $message = null;
        $editing = false;
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';

            if (!is_string($token) || !Csrf::validateToken($token)) {
                $errors[] = 'Недействительный CSRF-токен.';
            } else {
                $action = $_POST['action'] ?? '';

                try {
                    if ($action === 'delete') {
                        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

                        if ($id === false || $id <= 0) {
                            $errors[] = 'Некорректный идентификатор предмета.';
                        } elseif (!$this->items->delete($id)) {
                            $errors[] = 'Предмет не найден или уже удалён.';
                        } else {
                            header('Location: /admin_items.php', true, 303);
                            exit;
                        }
                    } elseif ($action === 'create' || $action === 'update') {
                        $data = [
                            'name' => $_POST['name'] ?? null,
                            'type' => $_POST['type'] ?? null,
                            'stat_bonus' => $_POST['stat_bonus'] ?? null,
                            'rarity' => $_POST['rarity'] ?? null,
                            'description' => $_POST['description'] ?? null
                        ];

                        $errors = $this->validator->validate($data);

                        $id = null;

                        if($action === 'update') {
                            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
                            
                            if($id === false || $id <= 0) {
                                $errors[] = 'Некорректный идентификатор предмета.';
                            } elseif ($this->items->getById($id) === false) {
                                $errors[] = 'Предмет не найден.';
                            }
                        }

                        if (empty($errors)) {
                            $data['name'] = trim($data['name']);
                            $data['type'] = trim($data['type']);
                            $data['description'] = trim($data['description']);
                            $data['stat_bonus'] = (int) $data['stat_bonus'];

                            if ($action === 'create') {
                                $this->items->create($data);
                            } else {
                                $this->items->update($id, $data);
                            }

                            header('Location: /admin_items.php', true, 303);
                            exit;
                        }

                        $old = $data;

                        if ($action === 'update') {
                            $editing = ['id' => $id];
                        }
                    } else {
                        $errors[] = 'Неизвестное действие.';
                    }
                } catch (\Throwable $e) {
                    error_log($e->getMessage());
                    $errors[] = 'Не удалось выполнить операцию. Проверьте данные и попробуйте снова.';
                }
            }
        }
        $filters = [
            'name' => is_string($_GET['name'] ?? null)
                ? trim($_GET['name'])
                : '',
            'type' => is_string($_GET['type'] ?? null)
                ? trim($_GET['type'])
                : '',
            'rarity' => is_string($_GET['rarity'] ?? null)
                ? trim($_GET['rarity'])
                : ''
        ];

        if (
            $filters['name'] !== '' ||
            $filters['type'] !== '' ||
            $filters['rarity'] !== ''
        ) {
            $items = $this->items->search($filters);
        } else {
            $items = $this->items->getAll();
        }

        if (isset($_GET['edit'])) {
            $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

            if ($editId !== false && $editId > 0) {
                $editing = $this->items->getById($editId);
            }
        }

        echo $this->twig->render('admin/items.twig', [
            'items' => $items,
            'filters' => $filters,
            'editing' => $editing,
            'old' => $old,
            'errors' => $errors,
            'message' => $message,
            'csrf_token' => Csrf::generateToken()
        ]);
    }
}