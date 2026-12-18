<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

const STORAGE_DIR = __DIR__ . '/storage';
const PROJECTS_FILE = STORAGE_DIR . '/projects.json';
const PROJECTS_SEED_FILE = STORAGE_DIR . '/projects.seed.json';
const ADMIN_FILE = STORAGE_DIR . '/admin.json';
const CALCULATOR_RATES_FILE = STORAGE_DIR . '/calculator-rates.json';
const CALCULATOR_RATES_SEED_FILE = STORAGE_DIR . '/calculator-rates.seed.json';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('portfolio_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_response(['error' => 'Некорректный формат запроса'], 400);
    }
    return $data;
}

function ensure_storage(): void
{
    if (!is_dir(STORAGE_DIR) && !mkdir(STORAGE_DIR, 0770, true) && !is_dir(STORAGE_DIR)) {
        json_response(['error' => 'Не удалось создать хранилище данных'], 500);
    }

    if (!file_exists(PROJECTS_FILE)) {
        $seed = file_exists(PROJECTS_SEED_FILE) ? file_get_contents(PROJECTS_SEED_FILE) : '[]';
        if ($seed === false || file_put_contents(PROJECTS_FILE, $seed, LOCK_EX) === false) {
            json_response(['error' => 'Не удалось инициализировать проекты'], 500);
        }
    }

    if (!file_exists(CALCULATOR_RATES_FILE)) {
        $seed = file_exists(CALCULATOR_RATES_SEED_FILE)
            ? file_get_contents(CALCULATOR_RATES_SEED_FILE)
            : '{"profiles":{}}';
        if ($seed === false || file_put_contents(CALCULATOR_RATES_FILE, $seed, LOCK_EX) === false) {
            json_response(['error' => 'Не удалось инициализировать ставки калькулятора'], 500);
        }
    }

    migrate_project_storage();
}

function migrate_project_storage(): void
{
    $projects = read_json_file(PROJECTS_FILE);
    $changed = false;
    $translations = [
        'studio' => [
            'shortDescription' => 'Сайт веб-студии с услугами, портфолио, калькулятором стоимости и формой связи с клиентами.',
            'description' => 'Сайт VKazakDon Studio разработан для презентации услуг веб-разработки, выполненных проектов и удобного взаимодействия с клиентами. В проекте реализованы структурированная подача услуг, портфолио, калькулятор предварительной стоимости, формы обратной связи и адаптивный интерфейс.',
            'features' => ['Презентация услуг веб-разработки', 'Каталог выполненных проектов', 'Калькулятор предварительной стоимости', 'Формы связи с клиентами', 'Адаптивный интерфейс'],
        ],
        'nativeplaces' => [
            'title' => 'Native Places',
            'shortDescription' => 'Интерактивная платформа для поиска достопримечательностей, мест отдыха, туристических маршрутов, жилья и рыбалки на одной карте.',
            'description' => 'Native Places — географическая платформа, объединяющая туризм, отдых, краеведение, размещение объявлений и поиск интересных мест на одной интерактивной карте. Пользователи могут изучать объекты, сохранять избранные места, составлять маршруты, вести заметки и взаимодействовать через личный кабинет. Архитектура проекта предусматривает развитие пользовательского контента, модерации и дополнительных сервисов.',
            'features' => ['Интерактивная карта с категориями объектов', 'Личный кабинет и избранные места', 'Создание маршрутов и планирование поездок', 'Достопримечательности и туристические объекты', 'Поиск жилья и мест отдыха', 'Сообщения и система поддержки', 'Адаптивный интерфейс', 'Масштабируемая архитектура'],
        ],
    ];

    foreach ($projects as &$project) {
        if (empty($project['slug'])) {
            $project['slug'] = project_public_slug($project);
            $changed = true;
        }
        foreach (['seoTitle', 'seoDescription', 'imageAlt'] as $field) {
            if (!array_key_exists($field, $project)) {
                $project[$field] = '';
                $changed = true;
            }
        }
        $id = (string)($project['id'] ?? '');
        if (isset($translations[$id]) && preg_match('/^[\x00-\x7F]+$/', (string)($project['shortDescription'] ?? ''))) {
            foreach ($translations[$id] as $field => $value) {
                $project[$field] = $value;
            }
            $changed = true;
        }
    }
    unset($project);

    if ($changed) {
        write_json_file(PROJECTS_FILE, array_values($projects));
    }
}

function read_json_file(string $path, array $fallback = []): array
{
    if (!file_exists($path)) {
        return $fallback;
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        json_response(['error' => 'Не удалось прочитать данные'], 500);
    }

    flock($handle, LOCK_SH);
    $raw = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    $data = json_decode($raw ?: '[]', true);

    return is_array($data) ? $data : $fallback;
}

function write_json_file(string $path, array $data): void
{
    $temporary = $path . '.tmp.' . bin2hex(random_bytes(6));
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($temporary, $json . PHP_EOL, LOCK_EX) === false) {
        json_response(['error' => 'Не удалось сохранить данные'], 500);
    }

    if (!rename($temporary, $path)) {
        @unlink($temporary);
        json_response(['error' => 'Не удалось завершить сохранение'], 500);
    }
    @chmod($path, 0660);
}

function is_authenticated(): bool
{
    start_secure_session();
    return isset($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] === true;
}

function require_auth(): void
{
    if (!is_authenticated()) {
        json_response(['error' => 'Требуется вход в админку'], 401);
    }
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function require_csrf(): void
{
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($provided === '' || !hash_equals(csrf_token(), $provided)) {
        json_response(['error' => 'Сессия устарела. Обновите страницу и войдите снова'], 403);
    }
}

function clean_text(mixed $value, int $maxLength): string
{
    $text = trim(is_string($value) ? $value : '');
    return mb_substr($text, 0, $maxLength);
}

function clean_url(mixed $value): string
{
    $url = clean_text($value, 1000);
    if ($url === '') {
        return '';
    }
    if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $url)) {
        json_response(['error' => 'Ссылка должна начинаться с http:// или https://'], 422);
    }
    return $url;
}

function clean_image_url(mixed $value): string
{
    $url = clean_text($value, 1000);
    if ($url === '') {
        return '';
    }
    if (str_starts_with($url, '/uploads/projects/') || str_starts_with($url, '/projects/')) {
        return $url;
    }
    return clean_url($url);
}

function clean_list(mixed $value, int $limit, int $itemLength): array
{
    if (!is_array($value)) {
        return [];
    }
    $items = [];
    foreach (array_slice($value, 0, $limit) as $item) {
        $cleaned = clean_text($item, $itemLength);
        if ($cleaned !== '') {
            $items[] = $cleaned;
        }
    }
    return array_values(array_unique($items));
}

function slugify(string $title): string
{
    $transliteration = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
        'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];
    $normalized = strtr(mb_strtolower(trim($title)), $transliteration);
    $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', $normalized), '-');
    return $slug !== '' ? $slug : 'project-' . date('Ymd-His');
}

function project_public_slug(array $project): string
{
    $stored = clean_text($project['slug'] ?? '', 160);
    if ($stored !== '') {
        return slugify($stored);
    }

    $legacyId = clean_text($project['id'] ?? '', 160);
    return $legacyId !== '' ? slugify($legacyId) : slugify((string)($project['title'] ?? 'project'));
}

function assert_unique_project_slug(array $projects, string $slug, string $currentId = ''): void
{
    foreach ($projects as $project) {
        if (($project['id'] ?? '') === $currentId) {
            continue;
        }
        if (project_public_slug($project) === $slug) {
            json_response(['error' => 'Такой адрес страницы уже используется'], 422);
        }
    }
}

function normalize_project(array $input, ?array $existing = null): array
{
    $title = clean_text($input['title'] ?? '', 150);
    $shortDescription = clean_text($input['shortDescription'] ?? '', 500);
    if ($title === '' || $shortDescription === '') {
        json_response(['error' => 'Заполните название и короткое описание'], 422);
    }

    $screenshots = [];
    foreach (array_slice(is_array($input['screenshots'] ?? null) ? $input['screenshots'] : [], 0, 20) as $url) {
        $cleaned = clean_image_url($url);
        if ($cleaned !== '') {
            $screenshots[] = $cleaned;
        }
    }

    $now = date(DATE_ATOM);
    $slugSource = clean_text($input['slug'] ?? '', 160);
    if ($slugSource === '') {
        $slugSource = clean_text($existing['slug'] ?? ($existing['id'] ?? $title), 160);
    }
    return [
        'id' => $existing['id'] ?? slugify($title) . '-' . bin2hex(random_bytes(3)),
        'slug' => slugify($slugSource),
        'title' => $title,
        'shortDescription' => $shortDescription,
        'description' => clean_text($input['description'] ?? '', 5000),
        'seoTitle' => clean_text($input['seoTitle'] ?? '', 80),
        'seoDescription' => clean_text($input['seoDescription'] ?? '', 200),
        'imageAlt' => clean_text($input['imageAlt'] ?? '', 200),
        'features' => clean_list($input['features'] ?? [], 30, 250),
        'stack' => clean_list($input['stack'] ?? [], 30, 80),
        'preview' => clean_image_url($input['preview'] ?? ''),
        'screenshots' => array_values(array_unique($screenshots)),
        'demoUrl' => clean_url($input['demoUrl'] ?? ''),
        'githubUrl' => clean_url($input['githubUrl'] ?? ''),
        'published' => filter_var($input['published'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'order' => max(0, min(10000, (int)($input['order'] ?? 0))),
        'createdAt' => $existing['createdAt'] ?? $now,
        'updatedAt' => $now,
    ];
}

ensure_storage();
