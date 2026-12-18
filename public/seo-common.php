<?php
declare(strict_types=1);

require_once __DIR__ . '/api/common.php';

const PORTFOLIO_BASE_URL = 'https://portfolio.vkazakdon.ru';
const PORTFOLIO_DEFAULT_IMAGE = '/portfolio-social.webp';

function seo_escape(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function seo_absolute_url(string $path): string
{
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }
    return PORTFOLIO_BASE_URL . '/' . ltrim($path, '/');
}

function seo_project_path(array $project): string
{
    return '/projects/' . project_public_slug($project) . '/';
}

function seo_project_title(array $project): string
{
    $custom = trim((string)($project['seoTitle'] ?? ''));
    return $custom !== '' ? $custom : (string)($project['title'] ?? 'Проект') . ' — проект Дмитрия Внукова';
}

function seo_project_description(array $project): string
{
    $custom = trim((string)($project['seoDescription'] ?? ''));
    return $custom !== '' ? $custom : (string)($project['shortDescription'] ?? '');
}

function seo_project_image(array $project): string
{
    $preview = trim((string)($project['preview'] ?? ''));
    return seo_absolute_url($preview !== '' ? $preview : PORTFOLIO_DEFAULT_IMAGE);
}

function seo_published_projects(): array
{
    $projects = read_json_file(PROJECTS_FILE);
    $published = array_values(array_filter(
        $projects,
        static fn(array $project): bool => ($project['published'] ?? false) === true
    ));
    usort($published, static fn(array $a, array $b): int =>
        (($a['order'] ?? 0) <=> ($b['order'] ?? 0))
        ?: strcmp((string)($a['title'] ?? ''), (string)($b['title'] ?? ''))
    );
    return $published;
}

function seo_find_project(string $slug): ?array
{
    foreach (seo_published_projects() as $project) {
        if (project_public_slug($project) === slugify($slug)) {
            return $project;
        }
    }
    return null;
}

function seo_json_ld(array $data): string
{
    return '<script type="application/ld+json">'
        . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)
        . '</script>';
}

function seo_head_markup(
    string $title,
    string $description,
    string $canonical,
    string $image,
    string $type = 'website',
    string $robots = 'index, follow',
    string $structuredData = ''
): string {
    return implode("\n", [
        '<title>' . seo_escape($title) . '</title>',
        '<meta name="description" content="' . seo_escape($description) . '" />',
        '<meta name="robots" content="' . seo_escape($robots) . '" />',
        '<link rel="canonical" href="' . seo_escape($canonical) . '" />',
        '<meta property="og:type" content="' . seo_escape($type) . '" />',
        '<meta property="og:locale" content="ru_RU" />',
        '<meta property="og:site_name" content="Портфолио Дмитрия Внукова" />',
        '<meta property="og:title" content="' . seo_escape($title) . '" />',
        '<meta property="og:description" content="' . seo_escape($description) . '" />',
        '<meta property="og:url" content="' . seo_escape($canonical) . '" />',
        '<meta property="og:image" content="' . seo_escape($image) . '" />',
        '<meta property="og:image:alt" content="' . seo_escape($title) . '" />',
        '<meta name="twitter:card" content="summary_large_image" />',
        '<meta name="twitter:title" content="' . seo_escape($title) . '" />',
        '<meta name="twitter:description" content="' . seo_escape($description) . '" />',
        '<meta name="twitter:image" content="' . seo_escape($image) . '" />',
        $structuredData,
    ]);
}

function seo_render_vite_page(
    string $head,
    string $fallbackBody,
    ?array $initialProject = null,
    string $cacheControl = 'public, max-age=300, must-revalidate'
): never
{
    $templatePath = __DIR__ . '/index.html';
    $template = file_exists($templatePath) ? file_get_contents($templatePath) : false;
    if ($template === false) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Не найден файл сборки index.html';
        exit;
    }

    $template = preg_replace('/\s*<title>.*?<\/title>/is', '', $template) ?? $template;
    $template = preg_replace('/\s*<meta\s+(?:name|property)=["\'](?:description|robots|og:[^"\']+|twitter:[^"\']+)["\'][^>]*>/i', '', $template) ?? $template;
    $template = preg_replace('/\s*<link\s+rel=["\']canonical["\'][^>]*>/i', '', $template) ?? $template;
    $template = str_replace('</head>', "\n" . $head . "\n</head>", $template);

    $initialScript = '';
    if ($initialProject !== null) {
        $json = json_encode(
            $initialProject,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        $initialScript = '<script>window.__PORTFOLIO_INITIAL_PROJECT__=' . $json . ';</script>';
    }

    $root = '<div id="root">' . $fallbackBody . '</div>' . $initialScript;
    $template = str_replace('<div id="root"></div>', $root, $template);

    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: ' . $cacheControl);
    echo $template;
    exit;
}
