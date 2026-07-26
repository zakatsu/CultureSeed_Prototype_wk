<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('register.php');
}
verify_csrf_token();
$nickname = trim((string)($_POST['nickname'] ?? ''));
$email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');
$passwordConfirm = (string)($_POST['password_confirm'] ?? '');
$errors = [];

if (text_length($nickname) < 1 || text_length($nickname) > 30) $errors[] = 'ニックネームは1〜30文字で入力してください。';
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || text_length($email) > 255) $errors[] = '有効なメールアドレスを入力してください。';
if (strlen($password) < 8) $errors[] = 'パスワードは8文字以上で入力してください。';
if (!hash_equals($password, $passwordConfirm)) $errors[] = '確認用パスワードが一致しません。';
$stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetchColumn()) $errors[] = 'このメールアドレスは登録済みです。';

if ($errors) {
    old_input(['nickname' => $nickname, 'email' => $email]);
    foreach ($errors as $error) flash('error', $error);
    redirect('register.php');
}

try {
    $stmt = $pdo->prepare(
        "INSERT INTO users (owner_token, email, password_hash, nickname, fan_state, onboarding_completed, created_at, updated_at)
         VALUES (?, ?, ?, ?, 'none', 0, NOW(), NOW())"
    );
    $stmt->execute([new_owner_token(), $email, password_hash($password, PASSWORD_DEFAULT), $nickname]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$pdo->lastInsertId();
    unset($_SESSION['csrf_token']);
    redirect('fan_relation.php');
} catch (Throwable $e) {
    error_log($e->__toString());
    old_input(['nickname' => $nickname, 'email' => $email]);
    flash('error', 'アカウントを作成できませんでした。もう一度お試しください。');
    redirect('register.php');
}
