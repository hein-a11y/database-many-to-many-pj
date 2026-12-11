<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function getConfig(): array
    {
        return require dirname(__DIR__) . '/config/database.php';
    }

    public static function connect(bool $withDatabase = true): PDO
    {
        if ($withDatabase && self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = self::getConfig();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;%scharset=%s',
            $config['host'],
            $config['port'],
            $withDatabase ? 'dbname=' . $config['database'] . ';' : '',
            $config['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $pdo = new PDO($dsn, $config['username'], $config['password'], $options);

        if ($withDatabase) {
            self::$pdo = $pdo;
        }

        return $pdo;
    }

    public static function resetConnection(): void
    {
        self::$pdo = null;
    }

    public static function runSqlFile(PDO $pdo, string $filePath): void
    {
        $sql = file_get_contents($filePath);
        if ($sql === false) {
            throw new PDOException("SQLファイルを読み込めませんでした: {$filePath}");
        }

        // Split statements on semicolons at line ends while stripping line comments.
        $lines = preg_split('/\R/u', $sql) ?: [];
        $buffer = '';
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with($trimmed, ';')) {
                $pdo->exec($buffer);
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            $pdo->exec($buffer);
        }
    }
}
