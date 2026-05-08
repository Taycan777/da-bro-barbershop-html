<?php

declare(strict_types=1);

require __DIR__ . '/../backend/bootstrap.php';

ensure_session_started();
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
