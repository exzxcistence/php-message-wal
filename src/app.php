<?php
declare(strict_types=1);

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $data, string $key): string
{
    return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : '';
}

function redirect(string $target = 'index.php'): void
{
    header('Location: ' . $target, true, 303);
    exit;
}

function flash(string $message, string $target = 'index.php'): void
{
    $_SESSION['notice'] = $message;
    redirect($target);
}

function fail(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . escape($_SESSION['csrf']) . '">';
}

function connect(array $config): PDO
{
    return new PDO($config['dsn'], $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_FOUND_ROWS => true,
    ]);
}

function query(PDO $db, string $sql, array $parameters = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($parameters);

    return $statement;
}

function messageId(array $input): int
{
    $id = filter_var(field($input, 'id'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
    if ($id === false) {
        fail(400, 'Неверный номер сообщения.');
    }

    return (int) $id;
}

function ownedMessage(PDO $db, int $id, int $userId, string $cutoff): array
{
    $message = query(
        $db,
        'SELECT id, body, created_at FROM messages WHERE id = ? AND user_id = ?',
        [$id, $userId]
    )->fetch();

    if ($message === false) {
        fail(404, 'Сообщение недоступно.');
    }
    if ($message['created_at'] <= $cutoff) {
        fail(403, 'Срок редактирования и удаления истёк.');
    }

    return $message;
}

function registerUser(PDO $db): void
{
    $name = trim(field($_POST, 'display_name'));
    $email = strtolower(trim(field($_POST, 'email')));
    $password = field($_POST, 'password');

    if (!preg_match('/\A.{1,80}\z/us', $name)) {
        flash('Укажи имя длиной от 1 до 80 символов.', 'index.php?view=register');
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Укажи корректный email.', 'index.php?view=register');
    }
    if (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) {
        flash('Используй пароль длиной от 8 до 72 байт.', 'index.php?view=register');
    }
    if ($password !== field($_POST, 'password_repeat')) {
        flash('Пароли не совпадают.', 'index.php?view=register');
    }

    try {
        query(
            $db,
            'INSERT INTO users (display_name, email, password_hash) VALUES (?, ?, ?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT)]
        );
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
            flash('Этот email уже зарегистрирован.', 'index.php?view=register');
        }
        throw $error;
    }

    flash('Аккаунт создан. Войди, чтобы открыть стену.', 'index.php?view=login');
}

function loginUser(PDO $db): void
{
    $email = strtolower(trim(field($_POST, 'email')));
    $user = query($db, 'SELECT id, display_name, password_hash FROM users WHERE email = ?', [$email])->fetch();
    $password = field($_POST, 'password');

    if (!$user || strlen($password) > 72 || strpos($password, "\0") !== false
        || !password_verify($password, $user['password_hash'])) {
        flash('Неверный email или пароль.', 'index.php?view=login');
    }

    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int) $user['id'],
        'display_name' => $user['display_name'],
        'csrf' => bin2hex(random_bytes(32)),
    ];
    redirect();
}

function logoutUser(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('index.php?view=login');
}

function changeMessage(PDO $db, string $action, int $userId, string $cutoff): void
{
    $id = $action === 'create' ? 0 : messageId($_POST);
    if ($action !== 'create') {
        ownedMessage($db, $id, $userId, $cutoff);
    }

    if ($action === 'delete') {
        $deleted = query(
            $db,
            'DELETE FROM messages WHERE id = ? AND user_id = ? AND created_at > ?',
            [$id, $userId, $cutoff]
        );
        if ($deleted->rowCount() === 0) {
            fail(404, 'Сообщение недоступно.');
        }
        flash('Сообщение удалено.');
    }

    $body = trim(field($_POST, 'body'));
    if (!preg_match('/\A.{1,2000}\z/us', $body)) {
        $target = $action === 'edit' ? 'index.php?view=edit&id=' . $id : 'index.php';
        flash('Сообщение должно содержать от 1 до 2000 символов.', $target);
    }

    if ($action === 'create') {
        query($db, 'INSERT INTO messages (user_id, body, created_at) VALUES (?, ?, UTC_TIMESTAMP())', [$userId, $body]);
        flash('Сообщение опубликовано.');
    }

    $updated = query(
        $db,
        'UPDATE messages SET body = ?, updated_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND created_at > ?',
        [$body, $id, $userId, $cutoff]
    );
    if ($updated->rowCount() === 0) {
        fail(404, 'Сообщение недоступно.');
    }
    flash('Сообщение обновлено.');
}
