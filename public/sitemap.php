<?php
declare(strict_types=1);
require_once __DIR__ . '/seo-common.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=300, must-revalidate');

$urls = [[
    'loc' => PORTFOLIO_BASE_URL . '/',
    'lastmod' => date('c', filemtime(PROJECTS_FILE) ?: time()),
]];
foreach (seo_published_projects() as $project) {
    $urls[] = [
        'loc' => seo_absolute_url(seo_project_path($project)),
        'lastmod' => (string)($project['updatedAt'] ?? $project['createdAt'] ?? ''),
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>' . seo_escape($url['loc']) . "</loc>\n";
    if ($url['lastmod'] !== '') {
        $timestamp = strtotime($url['lastmod']);
        if ($timestamp !== false) {
            echo '    <lastmod>' . gmdate('Y-m-d', $timestamp) . "</lastmod>\n";
        }
    }
    echo "  </url>\n";
}
echo '</urlset>' . "\n";
