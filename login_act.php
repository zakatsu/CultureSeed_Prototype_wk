<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}
verify_csrf_token();
$email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !$user['password_hash'] || !password_verify($password, $user['password_hash'])) {
    old_input(['email' => $email]);
    flash('error', 'メールアドレスまたはパスワードが正しくありません。');
    redirect('login.php');
}
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
unset($_SESSION['csrf_token']);
flash('success', 'ログインしました。');
redirect((bool)$user['onboarding_completed'] ? 'index.php' : 'fan_relation.php');
