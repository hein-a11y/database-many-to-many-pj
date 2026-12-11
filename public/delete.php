<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

use App\ArticleRepository;
use App\Helpers;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Helpers::redirect('index.php');
}

$token = $_POST['csrf_token'] ?? null;
if (!Helpers::verifyCsrf(is_string($token) ? $token : null)) {
    Helpers::setFlash('error', 'セキュリティトークンが無効です。');
    Helpers::redirect('index.php');
}

$articleId = filter_input(INPUT_POST, 'article_id', FILTER_VALIDATE_INT);
if ($articleId !== false && $articleId !== null && $articleId > 0) {
    $repo = new ArticleRepository(app_pdo());
    if ($repo->delete($articleId)) {
        Helpers::setFlash('success', '記事を削除しました。');
    } else {
        Helpers::setFlash('error', '対象の記事が見つかりませんでした。');
    }
} else {
    Helpers::setFlash('error', '無効な記事 ID です。');
}

Helpers::redirect('index.php');
