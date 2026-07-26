<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'CULTURE SEED';
$currentPage = $currentPage ?? '';
$headerUser = get_app_user($pdo);
$navItems = [
    'recommend' => ['他薦登録', 'index.php'],
    'discover' => ['探索', 'discover.php'],
    'events' => ['イベント', 'tournaments.php'],
    'mypage' => ['マイページ', 'mypage.php'],
];
$profileReady = $headerUser && (bool)$headerUser['onboarding_completed'];
$brandHref = !$headerUser ? 'login.php' : ($profileReady ? 'index.php' : 'fan_relation.php');
$styleVersion = (string)(filemtime(__DIR__ . '/../assets/css/style.css') ?: time());
$scriptVersion = (string)(filemtime(__DIR__ . '/../assets/js/app.js') ?: time());
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="コメント付きのおすすめ動画を見て、感想の保存や動画紹介ができるCULTURE SEEDプロトタイプ">
    <title><?= h($pageTitle) ?> | CULTURE SEED</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= h($styleVersion) ?>">
    <script src="assets/js/app.js?v=<?= h($scriptVersion) ?>" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= h($brandHref) ?>">CULTURE SEED</a>
    <?php if ($profileReady): ?>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav">MENU</button>
        <nav id="main-nav" class="main-nav" aria-label="メインナビゲーション">
            <?php foreach ($navItems as $key => [$label, $href]): ?>
                <a class="<?= $currentPage === $key ? 'is-current' : '' ?>" href="<?= h($href) ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php else: ?>
        <span></span>
    <?php endif; ?>
    <div class="header-tools">
        <?php if ($headerUser): ?>
            <details class="profile-menu">
                <summary aria-label="プロフィールメニュー"><?= h(mb_substr($headerUser['nickname'], 0, 1)) ?></summary>
                <div>
                    <strong><?= h($headerUser['nickname']) ?></strong>
                    <?php if ($profileReady): ?><a href="mypage.php">マイページ</a><?php endif; ?>
                    <a href="fan_relation.php">応援アーティスト設定</a>
                    <form action="logout.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <button type="submit">ログアウト</button>
                    </form>
                </div>
            </details>
        <?php else: ?>
            <a class="header-login" href="login.php">ログイン</a>
        <?php endif; ?>
    </div>
</header>
<?php foreach (consume_flashes() as $flash): ?>
    <div class="flash flash-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
<?php endforeach; ?>
<main>
