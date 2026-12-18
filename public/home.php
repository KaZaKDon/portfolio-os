<?php
declare(strict_types=1);
require_once __DIR__ . '/seo-common.php';

$projects = seo_published_projects();
$title = 'Дмитрий Внуков — Fullstack JavaScript-разработчик';
$description = 'Портфолио Fullstack-разработчика Дмитрия Внукова: React, Node.js, PHP, PostgreSQL, веб-приложения, сайты и цифровые сервисы.';
$canonical = PORTFOLIO_BASE_URL . '/';

$personSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    'name' => 'Дмитрий Внуков',
    'url' => $canonical,
    'jobTitle' => 'Fullstack JavaScript-разработчик',
    'email' => 'mailto:strannik19742@mail.ru',
    'sameAs' => ['https://github.com/KaZaKDon', 'https://t.me/KazakDmitriy'],
    'knowsAbout' => ['React', 'Node.js', 'JavaScript', 'PHP', 'PostgreSQL', 'REST API', 'WebSocket'],
];

$projectItems = [];
$cards = '';
foreach ($projects as $index => $project) {
    $path = seo_project_path($project);
    $url = seo_absolute_url($path);
    $projectItems[] = [
        '@type' => 'ListItem',
        'position' => $index + 1,
        'url' => $url,
        'name' => (string)($project['title'] ?? ''),
    ];
    $cards .= '<article class="seo-card">'
        . '<h2><a href="' . seo_escape($path) . '">' . seo_escape($project['title'] ?? '') . '</a></h2>'
        . '<p>' . seo_escape($project['shortDescription'] ?? '') . '</p>'
        . '</article>';
}

$itemListSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'ItemList',
    'name' => 'Проекты Дмитрия Внукова',
    'itemListElement' => $projectItems,
];

$body = '<main class="seo-shell">'
    . '<header class="seo-hero"><p class="seo-eyebrow">Fullstack JavaScript Developer</p>'
    . '<h1>Дмитрий Внуков — Fullstack-разработчик</h1>'
    . '<p>Создаю веб-приложения, сайты и цифровые сервисы на React, Node.js и PHP.</p></header>'
    . '<section class="seo-projects"><h2>Проекты</h2><div class="seo-grid">' . $cards . '</div></section>'
    . '<footer class="seo-footer"><a href="mailto:strannik19742@mail.ru">Написать на email</a> · <a href="https://t.me/KazakDmitriy">Telegram</a></footer>'
    . '</main>';

$structuredData = seo_json_ld($personSchema) . "\n" . seo_json_ld($itemListSchema);
$head = seo_head_markup($title, $description, $canonical, seo_absolute_url(PORTFOLIO_DEFAULT_IMAGE), 'website', 'index, follow', $structuredData);
seo_render_vite_page($head, $body);
