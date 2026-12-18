<?php
declare(strict_types=1);
require_once __DIR__ . '/seo-common.php';

header('X-Robots-Tag: noindex, nofollow', true);
$head = seo_head_markup(
    'Админка портфолио',
    'Панель управления портфолио.',
    PORTFOLIO_BASE_URL . '/admin',
    seo_absolute_url(PORTFOLIO_DEFAULT_IMAGE),
    'website',
    'noindex, nofollow'
);
seo_render_vite_page(
    $head,
    '<main class="seo-admin-loading"><h1>Админка портфолио</h1><p>Загружаем панель управления…</p></main>',
    null,
    'no-store'
);
