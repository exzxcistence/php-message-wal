<?php
declare(strict_types=1);

require __DIR__ . '/../src/app.php';

$config = require __DIR__ . '/../config.php';
$localConfig = __DIR__ . '/../config.local.php';
if (is_file($localConfig)) {
    $config = array_replace($config, require $localConfig);
}

$secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', $secure ? '1' : '0');
if (PHP_VERSION_ID >= 70300) {
    ini_set('session.cookie_samesite', 'Lax');
}
session_name('message_wall');
session_start();

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
$userId = (int) ($_SESSION['user_id'] ?? 0);
$view = field($_GET, 'view') ?: ($userId ? 'wall' : 'login');
$hours = (int) $config['edit_window_hours'];
$cutoff = gmdate('Y-m-d H:i:s', time() - $hours * 3600);
$messages = [];
$message = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
            fail(403, 'Не удалось проверить форму. Обнови страницу и попробуй снова.');
        }

        $action = field($_POST, 'action');
        if (!$userId && $action === 'register') {
            registerUser(connect($config));
        }
        if (!$userId && $action === 'login') {
            loginUser(connect($config));
        }
        if (!$userId) {
            fail(403, 'Войди, чтобы выполнить это действие.');
        }
        if ($action === 'logout') {
            logoutUser();
        }
        if (in_array($action, ['create', 'edit', 'delete'], true)) {
            changeMessage(connect($config), $action, $userId, $cutoff);
        }
        fail(400, 'Неизвестное действие.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET, POST');
        fail(405, 'Метод запроса не поддерживается.');
    }
    if (!in_array($view, ['wall', 'edit', 'login', 'register'], true)) {
        fail(404, 'Страница не найдена.');
    }
    if (!$userId && in_array($view, ['wall', 'edit'], true)) {
        redirect('index.php?view=login');
    }
    if ($userId && in_array($view, ['login', 'register'], true)) {
        redirect();
    }

    if ($view === 'wall') {
        $messages = query(
            connect($config),
            'SELECT m.id, m.user_id, m.body, m.created_at, m.updated_at, u.display_name
             FROM messages AS m JOIN users AS u ON u.id = m.user_id
             ORDER BY m.created_at DESC, m.id DESC'
        )->fetchAll();
    } elseif ($view === 'edit') {
        $message = ownedMessage(connect($config), messageId($_GET), $userId, $cutoff);
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    fail(500, 'База недоступна. Проверь, запущена ли MariaDB, импортирован ли database.sql и настроено ли подключение.');
}

$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
require __DIR__ . '/../src/view.php';
