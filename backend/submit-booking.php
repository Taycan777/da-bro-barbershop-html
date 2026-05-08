<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response([
        'success' => false,
        'message' => 'Метод запроса не поддерживается.',
    ], 405);
}

$name = trim((string) ($_POST['name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$serviceName = trim((string) ($_POST['service'] ?? ''));
$barberName = trim((string) ($_POST['barber'] ?? ''));
$comment = trim((string) ($_POST['comment'] ?? ''));

$errors = [];

if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
    $errors['name'] = 'Введите имя длиной от 2 до 80 символов.';
}

$normalizedPhone = normalize_phone($phone);

if ($normalizedPhone === '') {
    $errors['phone'] = 'Введите корректный номер телефона.';
}

if ($serviceName === '') {
    $errors['service'] = 'Выберите услугу.';
}

if ($comment !== '' && mb_strlen($comment) > 600) {
    $errors['comment'] = 'Комментарий не должен превышать 600 символов.';
}

if ($errors !== []) {
    json_response([
        'success' => false,
        'message' => 'Форма заполнена не полностью.',
        'errors' => $errors,
    ], 422);
}

try {
    $pdo = app_pdo();

    $serviceStatement = $pdo->prepare('SELECT id FROM services WHERE name = :name LIMIT 1');
    $serviceStatement->execute(['name' => $serviceName]);
    $service = $serviceStatement->fetch();

    if ($service === false) {
        json_response([
            'success' => false,
            'message' => 'Выбранная услуга не найдена в базе.',
            'errors' => [
                'service' => 'Выберите услугу из актуального списка.',
            ],
        ], 422);
    }

    $barberId = null;

    if ($barberName !== '') {
        $barberStatement = $pdo->prepare('SELECT id FROM barbers WHERE name = :name LIMIT 1');
        $barberStatement->execute(['name' => $barberName]);
        $barber = $barberStatement->fetch();

        if ($barber === false) {
            json_response([
                'success' => false,
                'message' => 'Выбранный мастер не найден в базе.',
                'errors' => [
                    'barber' => 'Выберите мастера из актуального списка или оставьте поле пустым.',
                ],
            ], 422);
        }

        $barberId = (int) $barber['id'];
    }

    $insertStatement = $pdo->prepare(
        'INSERT INTO appointments (client_name, phone, service_id, barber_id, comment, status, source)
         VALUES (:client_name, :phone, :service_id, :barber_id, :comment, :status, :source)'
    );

    $insertStatement->execute([
        'client_name' => $name,
        'phone' => $normalizedPhone,
        'service_id' => (int) $service['id'],
        'barber_id' => $barberId,
        'comment' => $comment !== '' ? $comment : null,
        'status' => 'new',
        'source' => 'site',
    ]);

    json_response([
        'success' => true,
        'message' => 'Заявка сохранена. Для подтверждения времени с вами свяжутся по указанному номеру.',
    ]);
} catch (Throwable $exception) {
    json_response([
        'success' => false,
        'message' => 'Во время сохранения заявки произошла ошибка. Проверьте подключение к базе данных.',
    ], 500);
}
