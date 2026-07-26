<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_user($pdo);
$userId = (int)$user['id'];

$stmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT v.artist_id)
     FROM inbox_deliveries d
     JOIN recommendations r ON r.id = d.recommendation_id
     JOIN videos v ON v.id = r.video_id
     WHERE d.user_id = ? AND d.delivered_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)"
);
$stmt->execute([$userId]);
$cultureCount = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM inbox_reactions ir
     JOIN inbox_deliveries d ON d.id = ir.delivery_id
     WHERE d.user_id = ? AND ir.reaction_type = 'reached'
       AND ir.created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)"
);
$stmt->execute([$userId]);
$reachedCount = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare(
    'SELECT COUNT(*) FROM recommendations WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)'
);
$stmt->execute([$userId]);
$sentCount = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare(
    "SELECT EXISTS(
        SELECT 1 FROM recommendations own_r
        JOIN inbox_deliveries d ON d.recommendation_id = own_r.id
        JOIN recommendations echo ON echo.source_delivery_id = d.id AND echo.status = 'active'
        WHERE own_r.user_id = ?
    )"
);
$stmt->execute([$userId]);
$wasEchoed = (bool)$stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT c.id, c.name,
            SUM(CASE WHEN ir.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS current_count,
            SUM(CASE WHEN ir.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                      AND ir.created_at < DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS previous_count
     FROM inbox_reactions ir
     JOIN inbox_deliveries d ON d.id = ir.delivery_id
     JOIN recommendations r ON r.id = d.recommendation_id
     JOIN recommendation_categories rc ON rc.recommendation_id = r.id
     JOIN categories c ON c.id = rc.category_id
     WHERE d.user_id = ? AND ir.reaction_type = 'reached'
       AND ir.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
     GROUP BY c.id
     ORDER BY (
         SUM(CASE WHEN ir.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END)
         - SUM(CASE WHEN ir.created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                    AND ir.created_at < DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END)
     ) DESC,
     SUM(CASE WHEN ir.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) DESC
     LIMIT 1"
);
$stmt->execute([$userId]);
$atlas = $stmt->fetch() ?: null;
$evidence = [];
if ($atlas) {
    $stmt = $pdo->prepare(
        "SELECT DISTINCT v.title, v.youtube_video_id, a.name AS artist_name
         FROM inbox_reactions ir
         JOIN inbox_deliveries d ON d.id = ir.delivery_id
         JOIN recommendations r ON r.id = d.recommendation_id
         JOIN recommendation_categories rc ON rc.recommendation_id = r.id AND rc.category_id = ?
         JOIN videos v ON v.id = r.video_id
         JOIN artists a ON a.id = v.artist_id
         WHERE d.user_id = ? AND ir.reaction_type = 'reached'
         ORDER BY ir.created_at DESC LIMIT 3"
    );
    $stmt->execute([$atlas['id'], $userId]);
    $evidence = $stmt->fetchAll();
}
$pickup = $pdo->query(
    'SELECT wp.description, v.title, v.youtube_video_id, a.name AS artist_name
     FROM weekly_pickups wp
     JOIN videos v ON v.id = wp.video_id
     JOIN artists a ON a.id = v.artist_id
     ORDER BY wp.week_start DESC, wp.published_at DESC LIMIT 1'
)->fetch() ?: null;

$excluded = get_excluded_artist_ids($pdo, $userId);
$params = [$userId, $userId];
$excludeSql = '';
if ($excluded) {
    $excludeSql = ' AND v.artist_id NOT IN (' . implode(',', array_fill(0, count($excluded), '?')) . ')';
    $params = array_merge($params, $excluded);
}
$stmt = $pdo->prepare(
    "SELECT r.id AS recommendation_id, v.title, v.youtube_video_id, a.name AS artist_name
     FROM recommendations r
     JOIN videos v ON v.id = r.video_id AND v.status = 'active'
     JOIN artists a ON a.id = v.artist_id
     WHERE r.status = 'active' AND r.user_id <> ?
       AND NOT EXISTS (SELECT 1 FROM inbox_deliveries d WHERE d.user_id = ? AND d.recommendation_id = r.id)
       $excludeSql
     ORDER BY r.created_at DESC LIMIT 3"
);
$stmt->execute($params);
$unseen = $stmt->fetchAll();

$pageTitle = '今週の利用履歴';
$currentPage = 'mypage';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero letter-hero">
    <p class="eyebrow">今週の利用履歴</p>
    <h1>今週見た動画と感想を確認する</h1>
    <p>見た動画、保存した感想、紹介した動画をまとめて確認できます。</p>
</section>
<section class="section-pad letter-layout">
    <article class="card story-card">
        <p class="eyebrow">今週のまとめ</p>
        <?php if ($cultureCount + $reachedCount + $sentCount === 0): ?>
            <h2>今週はまだ新しい反応が記録されていません</h2><p>受け取る時も、何も残さない時も、あなたのペースで大丈夫です。</p>
        <?php else: ?>
            <h2>今週は<?= $cultureCount ?>組のアーティストの動画を見ました。</h2>
            <p>そのうち<?= $reachedCount ?>本を「よかった」と保存し、<?= $sentCount ?>本を紹介しました。<?= $wasEchoed ? 'あなたが紹介した動画を、別の利用者も紹介しています。' : '紹介した動画に3人以上から感想が集まると、コメントを確認できます。' ?></p>
        <?php endif; ?>
    </article>
    <article class="card atlas-card">
        <p class="eyebrow">よかったと感じたポイント</p><h2>前の週との変化</h2>
        <?php if (!$atlas || (int)$atlas['current_count'] === 0): ?><p class="muted">変化を表示できる反応がまだありません。</p>
        <?php else: ?>
            <div class="atlas-change"><span><?= h($atlas['name']) ?></span><strong><?= (int)$atlas['current_count'] - (int)$atlas['previous_count'] >= 0 ? '+' : '' ?><?= (int)$atlas['current_count'] - (int)$atlas['previous_count'] ?></strong></div>
            <p>「<?= h($atlas['name']) ?>」をよかったと感じた回数が、前の7日間から変化しました。</p>
            <div class="evidence-list"><?php foreach ($evidence as $video): ?><a href="<?= h(youtube_url($video['youtube_video_id'])) ?>" target="_blank" rel="noopener"><img src="<?= h(youtube_thumbnail_url($video['youtube_video_id'])) ?>" alt=""><span><strong><?= h($video['title']) ?></strong><small><?= h($video['artist_name']) ?></small></span></a><?php endforeach; ?></div>
        <?php endif; ?>
    </article>
    <article class="card pickup-card">
        <p class="eyebrow">今週のピックアップ</p><h2>運営おすすめの1本</h2>
        <?php if ($pickup): ?>
            <img src="<?= h(youtube_thumbnail_url($pickup['youtube_video_id'])) ?>" alt=""><h3><?= h($pickup['title']) ?></h3><p class="artist-name"><?= h($pickup['artist_name']) ?></p><p><?= h($pickup['description']) ?></p><span class="note-badge">今週のおすすめ</span>
        <?php else: ?><p class="muted">今週のPICKUPはまだありません。</p><?php endif; ?>
    </article>
    <article class="card unseen-card">
        <p class="eyebrow">まだ見ていない動画</p><h2>次に見る候補</h2>
        <?php if (!$unseen): ?><p class="muted">今表示できる新しい候補はありません。</p>
        <?php else: ?><div class="unseen-list"><?php foreach ($unseen as $video): ?><a href="index.php?recommendation_id=<?= (int)$video['recommendation_id'] ?>"><img src="<?= h(youtube_thumbnail_url($video['youtube_video_id'])) ?>" alt=""><span><strong><?= h($video['title']) ?></strong><small><?= h($video['artist_name']) ?></small></span><b>受け取る →</b></a><?php endforeach; ?></div><?php endif; ?>
    </article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
