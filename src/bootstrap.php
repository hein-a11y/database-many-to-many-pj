<?php

declare(strict_types=1);

require_once __DIR__ . '/Helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/TagRepository.php';
require_once __DIR__ . '/ArticleRepository.php';

use App\Database;
use App\Helpers;

Helpers::ensureSession();

/**
 * Connects to MariaDB and renders a helpful Japanese setup notice if DB is unreachable or uninitialized.
 */
function app_pdo(): PDO
{
    try {
        return Database::connect(true);
    } catch (PDOException $e) {
        http_response_code(503);
        $msg = Helpers::e($e->getMessage());
        echo <<<HTML
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>データベース接続エラー | note-mini</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <main class="container setup-error">
    <h1>MariaDB に接続できませんでした</h1>
    <p>XAMPP コントロールパネルなどで MariaDB (MySQL) を起動し、初期セットアップを実行してください。</p>
    <pre role="region" aria-label="セットアップ手順" tabindex="0"><code>php scripts/setup.php --seed</code></pre>
    <p class="error-detail">詳細: {$msg}</p>
  </main>
</body>
</html>
HTML;
        exit;
    }
}
