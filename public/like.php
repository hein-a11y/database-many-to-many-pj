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
    Helpers::setFlash('error', '不正なリクエストです。');
    Helpers::redirect('index.php');
}

$articleId = filter_input(INPUT_POST, 'article_id', FILTER_VALIDATE_INT);
if ($articleId !== false && $articleId !== null && $articleId > 0) {
    $repo = new ArticleRepository(app_pdo());
    $repo->incrementLikes($articleId);
}

$redirect = 'index.php';
if (isset($_POST['redirect']) && is_string($_POST['redirect'])) {
    $candidate = trim($_POST['redirect']);
    $isRelativeFile = preg_match('/^[a-zA-Z0-9_\-]+\.php(\?.*)?$/', $candidate) === 1;
    $isSafeAbsolutePath = str_starts_with($candidate, '/') && !str_starts_with($candidate, '//');
    if ($isRelativeFile || $isSafeAbsolutePath) {
        $redirect = $candidate;
    }
}

Helpers::redirect($redirect);
