<?php

declare(strict_types=1);

require __DIR__ . '/../backend/bootstrap.php';

$username = require_admin();
$flashMessage = '';
$flashError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    $allowedStatuses = ['new', 'confirmed', 'completed', 'cancelled'];

    if (!verify_csrf_token($token)) {
        $flashError = 'Не удалось подтвердить действие. Обновите страницу и попробуйте снова.';
    } elseif ($appointmentId <= 0 || !in_array($status, $allowedStatuses, true)) {
        $flashError = 'Некорректные данные для обновления статуса.';
    } else {
        $updateStatement = app_pdo()->prepare('UPDATE appointments SET status = :status WHERE id = :id');
        $updateStatement->execute([
            'status' => $status,
            'id' => $appointmentId,
        ]);
        $flashMessage = 'Статус заявки обновлён.';
    }
}

$appointments = app_pdo()
    ->query(
        'SELECT
            appointments.id,
            appointments.client_name,
            appointments.phone,
            appointments.comment,
            appointments.status,
            appointments.created_at,
            services.name AS service_name,
            barbers.name AS barber_name
         FROM appointments
         INNER JOIN services ON services.id = appointments.service_id
         LEFT JOIN barbers ON barbers.id = appointments.barber_id
         ORDER BY appointments.created_at DESC'
    )
    ->fetchAll();

$stats = [
    'all' => count($appointments),
    'new' => count(array_filter($appointments, static fn (array $item): bool => $item['status'] === 'new')),
    'confirmed' => count(array_filter($appointments, static fn (array $item): bool => $item['status'] === 'confirmed')),
    'completed' => count(array_filter($appointments, static fn (array $item): bool => $item['status'] === 'completed')),
];

$csrfToken = create_csrf_token();
?>
<!DOCTYPE html>
<html lang="ru">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>DA.BRO | Журнал заявок</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="../css/styles.css" />
  </head>
  <body>
    <div class="site-shell">
      <main class="site-main admin-page">
        <section class="section">
          <div class="container admin-dashboard">
            <div class="section-header reveal is-visible">
              <span class="eyebrow">Журнал заявок</span>
              <h1 class="section-title">Система записи DA.BRO</h1>
              <p class="section-lead">Управляйте поступившими заявками, отслеживайте статусы и поддерживайте порядок в расписании барбершопа.</p>
            </div>

            <div class="admin-toolbar reveal is-visible">
              <div class="admin-welcome">Вход выполнен как <strong><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></strong></div>
              <div class="action-row admin-toolbar-actions">
                <a class="button-secondary" href="../contacts.html">Вернуться к сайту</a>
                <a class="button" href="logout.php">Выйти</a>
              </div>
            </div>

            <div class="admin-stats reveal is-visible">
              <article class="panel admin-stat-card">
                <span class="caps-label">Всего</span>
                <strong><?= $stats['all'] ?></strong>
                <p>Все заявки, поступившие с формы сайта.</p>
              </article>
              <article class="panel admin-stat-card">
                <span class="caps-label">Новые</span>
                <strong><?= $stats['new'] ?></strong>
                <p>Заявки, которые ещё не были подтверждены.</p>
              </article>
              <article class="panel admin-stat-card">
                <span class="caps-label">Подтверждены</span>
                <strong><?= $stats['confirmed'] ?></strong>
                <p>Клиенты, с которыми уже согласован визит.</p>
              </article>
              <article class="panel admin-stat-card">
                <span class="caps-label">Выполнены</span>
                <strong><?= $stats['completed'] ?></strong>
                <p>Завершённые записи, закрытые администратором.</p>
              </article>
            </div>

            <?php if ($flashMessage !== ''): ?>
              <div class="form-status is-success admin-status-message reveal is-visible"><?= htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php elseif ($flashError !== ''): ?>
              <div class="form-status is-error admin-status-message reveal is-visible"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div class="panel admin-table-panel reveal is-visible">
              <div class="admin-table-head">
                <h2 class="admin-table-title">Текущие заявки</h2>
                <p class="section-lead">Каждая запись хранит выбранную услугу, контакты, ориентир по мастеру и статус обработки.</p>
              </div>

              <div class="admin-table-wrap">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Клиент</th>
                      <th>Телефон</th>
                      <th>Услуга</th>
                      <th>Мастер</th>
                      <th>Комментарий</th>
                      <th>Дата</th>
                      <th>Статус</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if ($appointments === []): ?>
                      <tr>
                        <td colspan="8" class="admin-empty-row">Пока заявок нет. После первой отправки формы запись появится здесь.</td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($appointments as $appointment): ?>
                        <tr>
                          <td><?= (int) $appointment['id'] ?></td>
                          <td><?= htmlspecialchars($appointment['client_name'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($appointment['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($appointment['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($appointment['barber_name'] ?: 'Без предпочтений', ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($appointment['comment'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($appointment['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td>
                            <form class="admin-status-form" method="post" action="index.php">
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
                              <input type="hidden" name="appointment_id" value="<?= (int) $appointment['id'] ?>" />
                              <select class="form-select admin-status-select" name="status">
                                <?php foreach (['new' => 'Новая', 'confirmed' => 'Подтверждена', 'completed' => 'Выполнена', 'cancelled' => 'Отменена'] as $statusValue => $statusLabel): ?>
                                  <option value="<?= $statusValue ?>"<?= $appointment['status'] === $statusValue ? ' selected' : '' ?>><?= $statusLabel ?></option>
                                <?php endforeach; ?>
                              </select>
                              <button class="button-secondary admin-status-button" type="submit">Сохранить</button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </section>
      </main>
    </div>
  </body>
</html>
