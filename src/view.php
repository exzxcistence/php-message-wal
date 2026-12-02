<?php
$title = ['wall' => 'Стена сообщений', 'edit' => 'Редактировать сообщение', 'login' => 'Вход', 'register' => 'Регистрация'][$view];
$timezone = new DateTimeZone($config['display_timezone']);
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape($title) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
  <nav class="wrap" aria-label="Основное меню">
    <a class="brand" href="index.php">Стена</a>
    <?php if ($userId): ?>
      <span class="user"><?= escape($_SESSION['display_name']) ?></span>
      <form method="post" action="index.php">
        <?= csrfField() ?>
        <button class="secondary" name="action" value="logout">Выйти</button>
      </form>
    <?php else: ?>
      <a href="index.php?view=login"<?= $view === 'login' ? ' aria-current="page"' : '' ?>>Вход</a>
      <a href="index.php?view=register"<?= $view === 'register' ? ' aria-current="page"' : '' ?>>Регистрация</a>
    <?php endif; ?>
  </nav>
</header>

<main class="wrap">
  <h1><?= escape($title) ?></h1>
  <?php if ($notice !== ''): ?>
    <p class="notice" role="status"><?= escape($notice) ?></p>
  <?php endif; ?>

  <?php if ($view === 'login' || $view === 'register'): ?>
    <?php $register = $view === 'register'; ?>
    <form class="card fields" method="post" action="index.php">
      <?= csrfField() ?>
      <?php if ($register): ?>
        <label>Имя на стене <input name="display_name" maxlength="80" autocomplete="nickname" required></label>
      <?php endif; ?>
      <label>Email <input type="email" name="email" maxlength="254" autocomplete="email" required></label>
      <label>Пароль
        <input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
               <?= $register ? 'minlength="8"' : '' ?> maxlength="72" required>
      </label>
      <?php if ($register): ?>
        <label>Повтори пароль
          <input type="password" name="password_repeat" autocomplete="new-password" minlength="8" maxlength="72" required>
        </label>
      <?php endif; ?>
      <button name="action" value="<?= $view ?>"><?= $register ? 'Создать аккаунт' : 'Войти' ?></button>
    </form>
  <?php elseif ($view === 'edit'): ?>
    <form class="card fields" method="post" action="index.php">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
      <label>Сообщение <textarea name="body" maxlength="2000" rows="5" required><?= escape($message['body']) ?></textarea></label>
      <div class="actions">
        <button name="action" value="edit">Сохранить</button>
        <a href="index.php">Отмена</a>
      </div>
    </form>
  <?php else: ?>
    <form class="card fields" method="post" action="index.php">
      <?= csrfField() ?>
      <label>Сообщение <textarea name="body" maxlength="2000" rows="4" required></textarea></label>
      <p class="muted">Свои сообщения можно менять и удалять в течение <?= $hours ?> ч.</p>
      <button name="action" value="create">Опубликовать</button>
    </form>

    <section class="feed" aria-label="Сообщения">
      <?php if (!$messages): ?>
        <p class="muted">Сообщений пока нет.</p>
      <?php endif; ?>
      <?php foreach ($messages as $item): ?>
        <?php $created = new DateTimeImmutable($item['created_at'], new DateTimeZone('UTC')); ?>
        <article class="card message">
          <div class="meta">
            <strong><?= escape($item['display_name']) ?></strong>
            <time datetime="<?= $created->format(DATE_ATOM) ?>"><?= $created->setTimezone($timezone)->format('d.m.Y H:i') ?></time>
            <?php if ($item['updated_at'] !== null): ?><span>изменено</span><?php endif; ?>
          </div>
          <p class="body"><?= escape($item['body']) ?></p>
          <?php if ((int) $item['user_id'] === $userId && $item['created_at'] > $cutoff): ?>
            <div class="actions">
              <a href="index.php?view=edit&amp;id=<?= (int) $item['id'] ?>">Редактировать</a>
              <form method="post" action="index.php">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <button class="danger" name="action" value="delete">Удалить</button>
              </form>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
