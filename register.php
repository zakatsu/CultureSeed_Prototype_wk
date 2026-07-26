<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (get_app_user($pdo)) {
    redirect('index.php');
}
$old = consume_old_input();
$pageTitle = 'アカウント作成';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell">
    <div class="auth-card">
        <p class="eyebrow">START CULTURE SEED</p>
        <h1>アカウントを作成</h1>
        <p>登録後に、応援しているアーティストを選びます。</p>
        <form action="register_act.php" method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <label class="field"><span>ニックネーム</span><input type="text" name="nickname" maxlength="30" required autocomplete="nickname" value="<?= h($old['nickname'] ?? '') ?>"></label>
            <label class="field"><span>メールアドレス</span><input type="email" name="email" maxlength="255" required autocomplete="email" value="<?= h($old['email'] ?? '') ?>"></label>
            <label class="field"><span>パスワード（8文字以上）</span><input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
            <label class="field"><span>パスワード（確認）</span><input type="password" name="password_confirm" minlength="8" required autocomplete="new-password"></label>
            <button class="btn btn-primary btn-block" type="submit">アカウントを作成</button>
        </form>
        <p class="auth-switch">登録済みの方は <a href="login.php">ログイン</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
