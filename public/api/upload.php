<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';

require_auth();
require_csrf();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['error' => 'Метод не поддерживается'], 405);
}

if (!isset($_FILES['images'])) {
    json_response(['error' => 'Выберите изображения'], 422);
}

$files = $_FILES['images'];
$names = is_array($files['name']) ? $files['name'] : [$files['name']];
$temporaryNames = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
$errors = is_array($files['error']) ? $files['error'] : [$files['error']];
$sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

if (count($names) > 12) {
    json_response(['error' => 'За один раз можно загрузить не более 12 изображений'], 422);
}

$uploadDirectory = dirname(__DIR__) . '/uploads/projects';
if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
    json_response(['error' => 'Не удалось создать папку изображений'], 500);
}

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];
$result = [];
$finfo = new finfo(FILEINFO_MIME_TYPE);

foreach ($names as $index => $originalName) {
    if (($errors[$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_response(['error' => 'Одно из изображений не удалось загрузить'], 422);
    }
    if (($sizes[$index] ?? 0) > 8 * 1024 * 1024) {
        json_response(['error' => 'Размер изображения не должен превышать 8 МБ'], 422);
    }

    $temporaryName = $temporaryNames[$index] ?? '';
    $mime = $finfo->file($temporaryName);
    if (!isset($allowed[$mime]) || @getimagesize($temporaryName) === false) {
        json_response(['error' => 'Разрешены только JPEG, PNG и WebP'], 422);
    }

    $filename = date('Ymd-His') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $destination = $uploadDirectory . '/' . $filename;
    if (!move_uploaded_file($temporaryName, $destination)) {
        json_response(['error' => 'Не удалось сохранить изображение'], 500);
    }
    @chmod($destination, 0644);
    $result[] = [
        'name' => clean_text($originalName, 255),
        'url' => '/uploads/projects/' . $filename,
    ];
}

json_response(['images' => $result], 201);
