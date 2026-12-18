<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigins = [
    'https://vkazakdon.ru',
    'https://www.vkazakdon.ru',
];
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $rates = read_json_file(CALCULATOR_RATES_FILE, read_json_file(CALCULATOR_RATES_SEED_FILE));
    header('Cache-Control: no-store, max-age=0');
    json_response($rates);
}

if ($method !== 'PUT') {
    json_response(['error' => 'Метод не поддерживается'], 405);
}

require_auth();
require_csrf();
$data = request_json();
$inputProfiles = is_array($data['profiles'] ?? null) ? $data['profiles'] : [];
$profiles = [];
$profileKeys = ['junior', 'middle', 'senior'];
$complexityKeys = ['simple', 'medium', 'hard', 'pro'];

foreach ($profileKeys as $profileKey) {
    $inputProfile = is_array($inputProfiles[$profileKey] ?? null) ? $inputProfiles[$profileKey] : [];
    $profile = [];
    foreach ($complexityKeys as $complexityKey) {
        $value = filter_var($inputProfile[$complexityKey] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < 0 || $value > 10000000) {
            json_response(['error' => 'Каждая стоимость должна быть целым числом от 0 до 10 000 000 ₽'], 422);
        }
        $profile[$complexityKey] = $value;
    }

    if (!($profile['simple'] <= $profile['medium']
        && $profile['medium'] <= $profile['hard']
        && $profile['hard'] <= $profile['pro'])) {
        json_response(['error' => 'Внутри каждого уровня стоимость должна расти от простой сложности к Pro'], 422);
    }
    $profiles[$profileKey] = $profile;
}

foreach ($complexityKeys as $complexityKey) {
    if (!($profiles['junior'][$complexityKey] <= $profiles['middle'][$complexityKey]
        && $profiles['middle'][$complexityKey] <= $profiles['senior'][$complexityKey])) {
        json_response(['error' => 'Для каждой сложности ставка должна расти от Junior к Senior'], 422);
    }
}

$rates = [
    'profiles' => $profiles,
    'updatedAt' => date(DATE_ATOM),
];
write_json_file(CALCULATOR_RATES_FILE, $rates);
json_response($rates);
