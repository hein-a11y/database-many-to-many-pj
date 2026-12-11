<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Database.php';

use App\Database;

$seed = in_array('--seed', $argv, true);
$rootDir = dirname(__DIR__);

echo "MariaDB へ接続中...\n";
$pdo = Database::connect(false);

echo "スキーマ (database/schema.sql) を適用中...\n";
Database::runSqlFile($pdo, $rootDir . '/database/schema.sql');

if ($seed) {
    echo "サンプルデータ (database/seed.sql) を投入中...\n";
    Database::runSqlFile($pdo, $rootDir . '/database/seed.sql');
}

echo "セットアップが完了しました。\n";
