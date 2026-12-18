<?php
declare(strict_types=1);
require_once __DIR__ . '/seo-common.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$project = $slug !== '' ? seo_find_project($slug) : null;
if ($project === null) {
    require __DIR__ . '/404.php';
}

$title = seo_project_title($project);
$description = seo_project_description($project);
$canonical = seo_absolute_url(seo_project_path($project));
$image = seo_project_image($project);
$imageAlt = trim((string)($project['imageAlt'] ?? '')) ?: 'Главный экран проекта ' . (string)$project['title'];

$features = '';
foreach (($project['features'] ?? []) as $feature) {
    $features .= '<li>' . seo_escape($feature) . '</li>';
}
$stack = '';
foreach (($project['stack'] ?? []) as $technology) {
    $stack .= '<li>' . seo_escape($technology) . '</li>';
}
$actions = '';
if (!empty($project['demoUrl'])) {
    $actions .= '<a href="' . seo_escape($project['demoUrl']) . '" rel="noopener noreferrer">Открыть сайт</a>';
}
if (!empty($project['githubUrl'])) {
    $actions .= '<a href="' . seo_escape($project['githubUrl']) . '" rel="noopener noreferrer">GitHub</a>';
}

$body = '<main class="seo-shell seo-project-page">'
    . '<nav class="seo-breadcrumb"><a href="/">Портфолио</a><span>/</span><span>' . seo_escape($project['title']) . '</span></nav>'
    . '<article><header class="seo-hero"><p class="seo-eyebrow">Проект портфолио</p><h1>' . seo_escape($project['title']) . '</h1>'
    . '<p>' . seo_escape($project['shortDescription']) . '</p></header>'
    . (!empty($project['preview']) ? '<img class="seo-project-image" src="' . seo_escape($project['preview']) . '" alt="' . seo_escape($imageAlt) . '" />' : '')
    . (!empty($project['description']) ? '<section><h2>О проекте</h2><p>' . seo_escape($project['description']) . '</p></section>' : '')
    . ($features !== '' ? '<section><h2>Возможности</h2><ul>' . $features . '</ul></section>' : '')
    . ($stack !== '' ? '<section><h2>Технологии</h2><ul class="seo-tags">' . $stack . '</ul></section>' : '')
    . ($actions !== '' ? '<div class="seo-actions">' . $actions . '</div>' : '')
    . '</article></main>';

$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'CreativeWork',
    'name' => (string)$project['title'],
    'description' => $description,
    'url' => $canonical,
    'image' => $image,
    'author' => ['@type' => 'Person', 'name' => 'Дмитрий Внуков', 'url' => PORTFOLIO_BASE_URL . '/'],
    'dateCreated' => (string)($project['createdAt'] ?? ''),
    'dateModified' => (string)($project['updatedAt'] ?? ''),
    'keywords' => implode(', ', $project['stack'] ?? []),
];

$head = seo_head_markup($title, $description, $canonical, $image, 'article', 'index, follow', seo_json_ld($schema));
seo_render_vite_page($head, $body, $project);
