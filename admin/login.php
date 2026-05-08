<?php

declare(strict_types=1);

require __DIR__ . '/../backend/bootstrap.php';

ensure_session_started();

if (current_admin() !== null) {
    header('Location: index.php');
    exit;
}

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['csrf_token'] ?? '');
    $config = app_config()['admin'];

    if (!verify_csrf_token($token)) {
        $errorMessage = 'Срок действия формы истёк. Обновите страницу и попробуйте снова.';
    } elseif (!hash_equals($config['username'], $username) || !hash_equals($config['password'], $password)) {
        $errorMessage = 'Неверный логин или пароль администратора.';
    } else {
        $_SESSION['admin_user'] = $username;
        header('Location: index.php');
        exit;
    }
}

$csrfToken = create_csrf_token();
?>
<!DOCTYPE html>
<html lang="ru">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>DA.BRO | Вход администратора</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../css/styles.css" />
  </head>
  <body>
    <div class="site-shell">
      <main class="site-main admin-page">
        <section class="section">
          <div class="container admin-auth-layout">
            <div class="section-header section-header--stacked reveal is-visible">
              <span class="eyebrow">Админ-панель</span>
              <h1 class="section-title">Вход в журнал заявок DA.BRO.</h1>
              <p class="section-lead">Панель для работы с заявками, статусами и клиентскими записями.</p>
            </div>

            <div class="panel form-panel reveal is-visible">
              <form class="booking-form" method="post" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />

                <div class="form-grid admin-auth-grid">
                  <div class="form-field">
                    <label class="form-label" for="username">Логин</label>
                    <input class="form-input" id="username" name="username" type="text" autocomplete="username" placeholder="admin" />
                  </div>

                  <div class="form-field">
                    <label class="form-label" for="password">Пароль</label>
                    <input class="form-input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Пароль администратора" />
                  </div>
                </div>

                <div class="form-actions admin-auth-actions">
                  <div class="admin-auth-buttons">
                    <button class="button" type="submit">Войти</button>
                    <a class="button-secondary" href="../contacts.html">Вернуться к сайту</a>
                  </div>

                  <?php if ($errorMessage !== ''): ?>
                    <div class="form-status is-error admin-auth-status"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
                  <?php else: ?>
                    <div class="form-status admin-auth-status">Доступ только для сотрудников барбершопа.</div>
                  <?php endif; ?>
                </div>
              </form>
            </div>
          </div>
        </section>
      </main>
    </div>
  </body>
</html>
