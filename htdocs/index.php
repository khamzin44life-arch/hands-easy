<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

$config = require __DIR__ . '/config.example.php';
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace_recursive($config, require __DIR__ . '/config.local.php');
}
$content = require __DIR__ . '/content.php';
$pages = [
    'home' => 'Главная', 'about' => 'О нас', 'workshops' => 'Мастер-классы',
    'events' => 'Организация праздников', 'gifts' => 'Сертификаты', 'contacts' => 'Контакты',
    'booking' => 'Запись', 'account' => 'Личный кабинет', 'search' => 'Поиск',
    'sitemap' => 'Карта сайта', '404' => 'Страница не найдена',
];
$kinds = ['class' => 'Мастер-класс', 'event' => 'Праздник', 'gift' => 'Сертификат'];
$view = field($_GET, 'view', 'home');
if (!isset($pages[$view])) {
    $view = '404';
}
if ($view === '404') {
    http_response_code(404);
}

function field(array $data, string $key, string $default = ''): string
{
    return isset($data[$key]) && is_string($data[$key]) ? trim($data[$key]) : $default;
}

function h(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function linkTo(string $view, array $params = []): string
{
    return './index.php?' . http_build_query(['view' => $view] + $params);
}

function db(): PDO
{
    static $pdo;
    global $config;
    return $pdo ??= new PDO(
        getenv('HANDS_EASY_DSN') ?: $config['dsn'],
        $config['user'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}

function run(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function finish(string $view, string $message, array $params = []): never
{
    $_SESSION['notice'] = $message;
    header('Location: ' . linkTo($view, $params), true, 303);
    exit;
}

function validLength(string $value, int $min, int $max): bool
{
    return preg_match('/\A.{' . $min . ',' . $max . '}\z/us', $value) === 1;
}

function canRead(array $request, ?array $member): bool
{
    return $member !== null && ($member['role'] === 'staff' || (int) $request['user_id'] === (int) $member['id']);
}

function showEntries(array $items, string $prefix): void
{
    echo '<div class="entries">';
    foreach ($items as $index => [$title, $description]) {
        echo '<article id="' . h($prefix . '-' . ($index + 1)) . '"><h3>' . h($title) .
            '</h3><p>' . h($description) . '</p></article>';
    }
    echo '</div>';
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$member = $_SESSION['member'] ?? null;
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$error = '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
            http_response_code(403);
            throw new DomainException('Откройте страницу заново и повторите отправку.');
        }
        $action = field($_POST, 'action');
        if ($action === 'logout') {
            unset($_SESSION['member'], $_SESSION['csrf']);
            session_regenerate_id(true);
            finish('home', 'Вы вышли из личного кабинета.');
        }
        if ($action === 'register' || $action === 'login') {
            $email = strtolower(field($_POST, 'email'));
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $existing = run('SELECT * FROM users WHERE email = ?', [$email])->fetch();
            if ($action === 'register') {
                $name = field($_POST, 'name');
                if (!validLength($name, 2, 100) || !filter_var($email, FILTER_VALIDATE_EMAIL)
                    || strlen($email) > 190 || !validLength($password, 8, 72) || strlen($password) > 72) {
                    throw new DomainException('Проверьте имя, почту и пароль. Пароль должен содержать не менее 8 символов и не превышать допустимую длину.');
                }
                if ($existing) {
                    throw new DomainException('Эта почта уже зарегистрирована. Войдите в личный кабинет.');
                }
                try {
                    run('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)',
                        [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        throw new DomainException('Эта почта уже зарегистрирована. Войдите в личный кабинет.');
                    }
                    throw $exception;
                }
                $existing = run('SELECT * FROM users WHERE email = ?', [$email])->fetch();
            } elseif (!$existing || !password_verify($password, $existing['password_hash'])) {
                throw new DomainException('Почта или пароль указаны неверно.');
            }
            session_regenerate_id(true);
            $_SESSION['member'] = array_intersect_key($existing, array_flip(['id', 'name', 'email', 'role']));
            finish('account', $action === 'register' ? 'Учётная запись создана.' : 'Вход выполнен.');
        }
        if ($action === 'booking') {
            $kind = field($_POST, 'kind');
            $course = field($_POST, 'course');
            $name = $member['name'] ?? field($_POST, 'name');
            $email = $member['email'] ?? field($_POST, 'email');
            $date = field($_POST, 'date');
            $guestsInput = field($_POST, 'guests');
            $comment = field($_POST, 'comment');
            $subject = match ($kind) {
                'class' => $content['workshops'][$course][0] ?? '',
                'event' => field($_POST, 'event'),
                'gift' => field($_POST, 'gift'),
                default => '',
            };
            $allowed = match ($kind) {
                'class' => array_column($content['workshops'], 0),
                'event' => array_column($content['events'], 0),
                'gift' => array_column(array_slice($content['gifts'], 0, 3), 0),
                default => [],
            };
            if (!in_array($subject, $allowed, true) || !validLength($name, 2, 100)
                || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !validLength($comment, 0, 1000)) {
                throw new DomainException('Проверьте выбранную услугу, имя, почту и длину комментария.');
            }
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($date !== '' && (!$parsedDate || $parsedDate->format('Y-m-d') !== $date)) {
                throw new DomainException('Укажите корректную дату.');
            }
            $guests = filter_var($guestsInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
            if ($kind === 'event' && $guests === false) {
                throw new DomainException('Укажите количество гостей от 1 до 50.');
            }
            run('INSERT INTO requests (user_id, kind, subject, name, email, preferred_date, guests, comment)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$member['id'] ?? null, $kind, $subject, $name, $email, $date ?: null,
                    $kind === 'event' ? $guests : null, $comment]);
            finish('booking', 'Заявка принята. Дата будет подтверждена отдельно.', ['kind' => $kind]);
        }
        if ($action === 'message') {
            $requestId = filter_var(field($_POST, 'request'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $request = $requestId ? run('SELECT * FROM requests WHERE id = ?', [$requestId])->fetch() : false;
            if (!$request || !canRead($request, $member)) {
                http_response_code(403);
                throw new DomainException('Переписка недоступна.');
            }
            $body = field($_POST, 'body');
            if (!validLength($body, 1, 1500)) {
                throw new DomainException('Напишите сообщение длиной до 1500 символов.');
            }
            run('INSERT INTO messages (request_id, author_id, body) VALUES (?, ?, ?)', [$requestId, $member['id'], $body]);
            finish('account', 'Сообщение отправлено.', ['request' => $requestId]);
        }
        http_response_code(400);
        throw new DomainException('Не удалось определить действие формы.');
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
        $error = 'Не удалось выполнить действие. Попробуйте ещё раз позже.';
    }
}

$requests = [];
$thread = null;
$messages = [];
if ($view === 'account' && $member) {
    try {
        $requestId = filter_var(field($_GET, 'request'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($requestId) {
            $selected = run('SELECT * FROM requests WHERE id = ?', [$requestId])->fetch();
            if ($selected && canRead($selected, $member)) {
                $thread = $selected;
                $messages = run('SELECT messages.*, users.name, users.role FROM messages
                                 JOIN users ON users.id = messages.author_id
                                 WHERE request_id = ? ORDER BY messages.id', [$requestId])->fetchAll();
            } elseif ($error === '') {
                http_response_code(404);
                $error = 'Заявка не найдена.';
            }
        }
        $requests = $member['role'] === 'staff'
            ? run('SELECT * FROM requests ORDER BY id DESC')->fetchAll()
            : run('SELECT * FROM requests WHERE user_id = ? ORDER BY id DESC', [$member['id']])->fetchAll();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(503);
        $error = 'Не удалось загрузить личный кабинет. Попробуйте ещё раз позже.';
    }
}

require __DIR__ . '/layout.php';
