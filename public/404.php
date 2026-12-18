<?php
declare(strict_types=1);
http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow', true);
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>404 — страница не найдена</title>
  <style>
    *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#10182b;color:#eef3ff;font-family:Inter,system-ui,sans-serif}.card{width:min(560px,100%);padding:42px;border:1px solid #33466f;border-radius:20px;background:#18233d;box-shadow:0 24px 70px #05091480}.code{font-size:72px;font-weight:900;color:#6f9cff}h1{margin:6px 0 12px;font-size:28px}p{color:#b8c4dc;line-height:1.6}a{display:inline-block;margin-top:14px;padding:12px 18px;border-radius:10px;background:#3569e8;color:#fff;text-decoration:none;font-weight:700}
  </style>
</head>
<body><main class="card"><div class="code">404</div><h1>Страница не найдена</h1><p>Возможно, проект был удалён, его адрес изменился или в ссылке есть ошибка.</p><a href="/">Вернуться в портфолио</a></main></body>
</html>
<?php exit; ?>
