<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function new_owner_token(): string
{
    return bin2hex(random_bytes(32));
}

function get_app_user(PDO $pdo): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch() ?: null;
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function require_login(PDO $pdo): array
{
    $user = get_app_user($pdo);
    if (!$user) {
        flash('info', 'ログインしてください。');
        redirect('login.php');
    }
    return $user;
}

function require_user(PDO $pdo): array
{
    $user = require_login($pdo);
    if (!(bool)$user['onboarding_completed']) {
        flash('info', '最初に応援するアーティストを登録してください。');
        redirect('fan_relation.php');
    }
    return $user;
}
