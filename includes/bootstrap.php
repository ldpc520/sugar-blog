<?php
declare(strict_types=1);

define('BLOG_VERSION', '1.3.0');
define('UPDATE_REPO', 'ldpc520/sugar-blog'); // GitHub 镜像
define('UPDATE_REPO_GITEE', 'ldtv/sugar-blog'); // Gitee 优先

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Shanghai');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => $isHttps,
        'use_strict_mode' => true,
    ]);
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/markdown.php';
