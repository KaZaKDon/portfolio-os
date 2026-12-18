<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$projects = read_json_file(PROJECTS_FILE);

if ($method === 'GET') {
    $adminView = ($_GET['admin'] ?? '') === '1';
    if ($adminView) {
        require_auth();
    } else {
        $projects = array_values(array_filter($projects, static fn(array $project): bool => ($project['published'] ?? false) === true));
    }
    usort($projects, static fn(array $a, array $b): int => (($a['order'] ?? 0) <=> ($b['order'] ?? 0)) ?: strcmp((string)($a['title'] ?? ''), (string)($b['title'] ?? '')));
    json_response(['projects' => $projects]);
}

require_auth();
require_csrf();
$data = request_json();

if ($method === 'POST') {
    $project = normalize_project($data);
    assert_unique_project_slug($projects, $project['slug']);
    $projects[] = $project;
    write_json_file(PROJECTS_FILE, array_values($projects));
    json_response(['project' => $project], 201);
}

if ($method === 'PUT') {
    $id = clean_text($data['id'] ?? '', 150);
    $index = array_search($id, array_column($projects, 'id'), true);
    if ($id === '' || $index === false) {
        json_response(['error' => 'Проект не найден'], 404);
    }
    $project = normalize_project($data, $projects[$index]);
    assert_unique_project_slug($projects, $project['slug'], $project['id']);
    $projects[$index] = $project;
    write_json_file(PROJECTS_FILE, array_values($projects));
    json_response(['project' => $project]);
}

if ($method === 'DELETE') {
    $id = clean_text($data['id'] ?? '', 150);
    $index = array_search($id, array_column($projects, 'id'), true);
    if ($id === '' || $index === false) {
        json_response(['error' => 'Проект не найден'], 404);
    }
    array_splice($projects, (int)$index, 1);
    write_json_file(PROJECTS_FILE, array_values($projects));
    json_response(['deleted' => true]);
}

json_response(['error' => 'Метод не поддерживается'], 405);
