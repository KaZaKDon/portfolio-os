<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';

start_secure_session();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    json_response([
        'authenticated' => is_authenticated(),
        'setupRequired' => !file_exists(ADMIN_FILE),
        'csrfToken' => is_authenticated() ? csrf_token() : '',
    ]);
}

if ($method !== 'POST') {
    json_response(['error' => 'Метод не поддерживается'], 405);
}

$data = request_json();
$action = $data['action'] ?? '';

if ($action === 'setup') {
    if (file_exists(ADMIN_FILE)) {
        json_response(['error' => 'Администратор уже создан'], 409);
    }

    $username = clean_text($data['username'] ?? '', 80);
    $password = is_string($data['password'] ?? null) ? $data['password'] : '';
    $confirmation = is_string($data['confirmation'] ?? null) ? $data['confirmation'] : '';
    $setupKey = is_string($data['setupKey'] ?? null) ? $data['setupKey'] : '';
    if (!hash_equals(PORTFOLIO_SETUP_KEY, $setupKey)) {
        json_response(['error' => 'Неверный одноразовый ключ установки'], 403);
    }
    if (!preg_match('/^[\p{L}\p{N}_.-]{3,80}$/u', $username)) {
        json_response(['error' => 'Логин: от 3 символов, буквы, цифры, точка, дефис или подчёркивание'], 422);
    }
    if (mb_strlen($password) < 12) {
        json_response(['error' => 'Пароль должен содержать не менее 12 символов'], 422);
    }
    if (!hash_equals($password, $confirmation)) {
        json_response(['error' => 'Пароли не совпадают'], 422);
    }

    $admin = [
        'username' => $username,
        'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
        'createdAt' => date(DATE_ATOM),
    ];
    write_json_file(ADMIN_FILE, $admin);
    session_regenerate_id(true);
    $_SESSION['admin_authenticated'] = true;
    $_SESSION['admin_username'] = $username;
    json_response(['authenticated' => true, 'setupRequired' => false, 'csrfToken' => csrf_token()]);
}

if ($action === 'login') {
    if (!file_exists(ADMIN_FILE)) {
        json_response(['error' => 'Сначала выполните первичную настройку'], 409);
    }

    $blockedUntil = (int)($_SESSION['login_blocked_until'] ?? 0);
    if ($blockedUntil > time()) {
        json_response(['error' => 'Слишком много попыток. Повторите вход через несколько минут'], 429);
    }

    $admin = read_json_file(ADMIN_FILE);
    $username = clean_text($data['username'] ?? '', 80);
    $password = is_string($data['password'] ?? null) ? $data['password'] : '';
    $valid = isset($admin['username'], $admin['passwordHash'])
        && hash_equals((string)$admin['username'], $username)
        && password_verify($password, (string)$admin['passwordHash']);

    if (!$valid) {
        $_SESSION['login_attempts'] = ((int)($_SESSION['login_attempts'] ?? 0)) + 1;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_blocked_until'] = time() + 300;
        }
        usleep(250000);
        json_response(['error' => 'Неверный логин или пароль'], 401);
    }

    session_regenerate_id(true);
    $_SESSION['admin_authenticated'] = true;
    $_SESSION['admin_username'] = $username;
    unset($_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
    json_response(['authenticated' => true, 'setupRequired' => false, 'csrfToken' => csrf_token()]);
}

if ($action === 'logout') {
    require_auth();
    require_csrf();
    $_SESSION = [];
    session_destroy();
    json_response(['authenticated' => false, 'setupRequired' => false, 'csrfToken' => '']);
}

json_response(['error' => 'Неизвестное действие'], 400);
