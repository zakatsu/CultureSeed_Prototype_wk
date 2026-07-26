<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
$userId = (int)$user['id'];
$weekStartSql = 'DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM inbox_deliveries WHERE user_id = ? AND delivered_at >= $weekStartSql");
$stmt->execute([$userId]);
$receivedCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM inbox_reactions ir
     JOIN inbox_deliveries d ON d.id = ir.delivery_id
     WHERE d.user_id = ? AND ir.reaction_type <> 'skipped' AND ir.created_at >= $weekStartSql"
);
$stmt->execute([$userId]);
$reactionCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM recommendations WHERE user_id = ? AND created_at >= $weekStartSql");
$stmt->execute([$userId]);
$introducedCount = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT ir.reaction_type, ir.comment, ir.created_at, v.title, v.youtube_video_id, a.name AS artist_name
     FROM inbox_reactions ir
     JOIN inbox_deliveries d ON d.id = ir.delivery_id
     JOIN recommendations r ON r.id = d.recommendation_id
     JOIN videos v ON v.id = r.video_id
     JOIN artists a ON a.id = v.artist_id
     WHERE d.user_id = ? AND ir.reaction_type <> 'skipped'
     ORDER BY ir.updated_at DESC
     LIMIT 5"
);
$stmt->execute([$userId]);
$recentReactions = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT r.id, r.recommendation_type, r.comment, r.status, r.created_at,
            v.title, v.youtube_video_id, a.name AS artist_name,
            COUNT(DISTINCT CASE WHEN ir.id IS NOT NULL THEN d.user_id END) AS response_count
     FROM recommendations r
     JOIN videos v ON v.id = r.video_id
     JOIN artists a ON a.id = v.artist_id
     LEFT JOIN inbox_deliveries d ON d.recommendation_id = r.id
     LEFT JOIN inbox_reactions ir ON ir.delivery_id = d.id
     WHERE r.user_id = ?
     GROUP BY r.id
     ORDER BY r.created_at DESC
     LIMIT 5"
);
$stmt->execute([$userId]);
$introducedVideos = $stmt->fetchAll();

$reactionLabels = [
    'reached' => 'よかった',
    'unsure' => 'まだ分からない',
    'not_for_me' => '今回は合わなかった',
    'skipped' => '今回は見送った',
];

$pageTitle = '振り返る';
$currentPage = 'mypage';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <p class="eyebrow">振り返る</p>
    <h1>見た動画と紹介した動画を確認する</h1>
    <p>今週の利用状況、保存した感想、紹介した動画への反応をまとめて確認できます。</p>
</section>

<section class="activity-summary section-pad">
    <article><span>今週見た動画</span><strong><?= $receivedCount ?></strong><small>本</small></article>
    <article><span>保存した感想</span><strong><?= $reactionCount ?></strong><small>件</small></article>
    <article><span>紹介した動画</span><strong><?= $introducedCount ?></strong><small>本</small></article>
</section>

<section class="activity-columns section-pad">
    <section class="card activity-panel">
        <div class="content-heading">
            <div><p class="eyebrow">最近の感想</p><h2>見た動画</h2></div>
            <a class="text-link" href="letter.php">今週のまとめを見る</a>
        </div>
        <?php if (!$recentReactions): ?>
            <div class="panel-empty"><p>保存した感想はまだありません。</p><a class="btn btn-primary" href="index.php">おすすめ動画を見る</a></div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($recentReactions as $item): ?>
                    <article>
                        <img src="<?= h(youtube_thumbnail_url($item['youtube_video_id'])) ?>" alt="">
                        <div>
                            <span class="reaction-badge"><?= h($reactionLabels[$item['reaction_type']] ?? $item['reaction_type']) ?></span>
                            <strong><?= h($item['title']) ?></strong>
                            <small><?= h($item['artist_name']) ?></small>
                            <?php if ($item['comment']): ?><p><?= h($item['comment']) ?></p><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="card activity-panel">
        <div class="content-heading">
            <div><p class="eyebrow">紹介した動画</p><h2>公開状況と反応</h2></div>
            <a class="text-link" href="my_seeds.php">すべて管理する</a>
        </div>
        <?php if (!$introducedVideos): ?>
            <div class="panel-empty"><p>紹介した動画はまだありません。</p><a class="btn btn-primary" href="index.php#give">動画を他薦する</a></div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($introducedVideos as $item): ?>
                    <article class="<?= $item['status'] === 'deleted' ? 'is-muted' : '' ?>">
                        <img src="<?= h(youtube_thumbnail_url($item['youtube_video_id'])) ?>" alt="">
                        <div>
                            <span class="type-badge"><?= h(recommendation_type_label($item['recommendation_type'])) ?></span>
                            <strong><?= h($item['title']) ?></strong>
                            <small><?= h($item['artist_name']) ?></small>
                            <?php if ($item['status'] === 'deleted'): ?>
                                <p>削除済み</p>
                            <?php elseif ((int)$item['response_count'] >= SEED_REACH_MIN_RESPONSES): ?>
                                <a class="inline-action" href="seed_reach.php">集まった感想を見る →</a>
                            <?php else: ?>
                                <p>感想を集計中です</p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>

<section class="settings-link section-pad compact-pad">
    <a class="btn btn-secondary" href="mypage.php">マイページへ戻る</a>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
