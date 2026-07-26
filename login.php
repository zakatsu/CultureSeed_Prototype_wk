<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (get_app_user($pdo)) {
    redirect('index.php');
}
$old = consume_old_input();
$pageTitle = 'ログイン';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell">
    <div class="auth-card">
        <p class="eyebrow">WELCOME BACK</p>
        <h1>ログイン</h1>
        <p>おすすめを受け取り、プレイリストの続きを楽しめます。</p>
        <form action="login_act.php" method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <label class="field"><span>メールアドレス</span><input type="email" name="email" required autocomplete="email" value="<?= h($old['email'] ?? '') ?>"></label>
            <label class="field"><span>パスワード</span><input type="password" name="password" required autocomplete="current-password"></label>
            <button class="btn btn-primary btn-block" type="submit">ログイン</button>
        </form>
        <p class="auth-switch">はじめての方は <a href="register.php">アカウントを作成</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
