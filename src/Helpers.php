<?php

declare(strict_types=1);

namespace App;

final class Helpers
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
            ]);
        }
    }

    public static function csrfToken(): string
    {
        self::ensureSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::ensureSession();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        return is_string($token) && is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }

    public static function setFlash(string $type, string $message): void
    {
        self::ensureSession();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public static function consumeFlash(): ?array
    {
        self::ensureSession();
        if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
            return null;
        }
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }

    public static function normalizeTagName(string $raw): string
    {
        $clean = trim($raw);
        $clean = preg_replace('/^[#＃]+/u', '', $clean) ?? $clean;
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;
        $clean = trim($clean);
        if ($clean === '') {
            return '';
        }
        return mb_substr($clean, 0, 64, 'UTF-8');
    }

    /**
     * @return string[]
     */
    public static function parseTagInput(string $raw): array
    {
        $parts = preg_split('/[,、;\r\n]+/u', $raw) ?: [];
        $unique = [];
        $seen = [];

        foreach ($parts as $part) {
            $name = self::normalizeTagName($part);
            if ($name === '') {
                continue;
            }
            $key = mb_strtolower($name, 'UTF-8');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $name;
        }

        return $unique;
    }

    public static function slugifyTag(string $name): string
    {
        $normalized = mb_strtolower(self::normalizeTagName($name), 'UTF-8');
        $slug = preg_replace('/[^\p{L}\p{N}]+/u', '-', $normalized) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'tag-' . substr(sha1($name), 0, 8);
        }
        return mb_substr($slug, 0, 100, 'UTF-8');
    }

    public static function buildExcerpt(string $body, int $maxWidth = 170): string
    {
        $plain = preg_replace('/^#{1,3}\s+/mu', '', $body) ?? $body;
        $plain = preg_replace('/\s+/u', ' ', trim($plain)) ?? '';
        return mb_strimwidth($plain, 0, $maxWidth, '…', 'UTF-8');
    }

    public static function estimateReadingMinutes(string $body): int
    {
        $length = mb_strlen(preg_replace('/\s+/u', '', $body) ?? '', 'UTF-8');
        return max(1, (int) ceil($length / 450));
    }

    public static function formatDate(?string $datetime): string
    {
        if ($datetime === null || $datetime === '') {
            return '下書き';
        }
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        return date('Y年n月j日 H:i', $ts);
    }

    public static function renderArticleBody(string $body): string
    {
        $lines = preg_split('/\R/u', trim($body)) ?: [];
        $html = [];
        $paragraphBuffer = [];
        $inList = false;

        $flushParagraph = static function () use (&$paragraphBuffer, &$html): void {
            if ($paragraphBuffer !== []) {
                $escapedLines = array_map(static fn (string $l): string => self::e($l), $paragraphBuffer);
                $html[] = '<p>' . implode('<br>', $escapedLines) . '</p>';
                $paragraphBuffer = [];
            }
        };

        $closeList = static function () use (&$inList, &$html): void {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                $flushParagraph();
                $closeList();
                continue;
            }

            if (preg_match('/^###\s+(.+)$/u', $trimmed, $m) === 1) {
                $flushParagraph();
                $closeList();
                $html[] = '<h3>' . self::e($m[1]) . '</h3>';
                continue;
            }

            if (preg_match('/^##\s+(.+)$/u', $trimmed, $m) === 1) {
                $flushParagraph();
                $closeList();
                $html[] = '<h2>' . self::e($m[1]) . '</h2>';
                continue;
            }

            if (preg_match('/^[-*]\s+(.+)$/u', $trimmed, $m) === 1) {
                $flushParagraph();
                if (!$inList) {
                    $html[] = '<ul>';
                    $inList = true;
                }
                $html[] = '<li>' . self::e($m[1]) . '</li>';
                continue;
            }

            $closeList();
            $paragraphBuffer[] = $trimmed;
        }

        $flushParagraph();
        $closeList();

        return implode("\n", $html);
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . $path);
        exit;
    }
}
