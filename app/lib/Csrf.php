<?php
declare(strict_types=1);

namespace App;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function iniBytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1') return PHP_INT_MAX;
        $n = (int)$v;
        return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
    }

    public static function check(): void
    {
        // post_max_size aşıldıysa PHP formu tamamen boşaltır: "oturum doldu" yerine doğru hatayı göster
        $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($len > 0 && !$_POST && !$_FILES && $len > self::iniBytes((string)ini_get('post_max_size'))) {
            abort(413, t('upload.err.size') . ' (' . t('upload.err.server_limit', ['n' => ini_get('post_max_size')]) . ')');
        }
        $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $sent)) {
            abort(403, t('error.csrf'));
        }
    }
}
