<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
$stmt = $pdo->prepare(
    "SELECT r.id, r.recommendation_type, r.created_at, v.title, v.youtube_video_id,
            a.name AS artist_name,
            COUNT(DISTINCT CASE WHEN ir.id IS NOT NULL THEN d.user_id END) AS response_count,
            EXISTS(
                SELECT 1 FROM inbox_deliveries source_d
                JOIN recommendations echo ON echo.source_delivery_id = source_d.id AND echo.status = 'active'
                WHERE source_d.recommendation_id = r.id
            ) AS has_echo
     FROM recommendations r
     JOIN videos v ON v.id = r.video_id
     JOIN artists a ON a.id = v.artist_id
     LEFT JOIN inbox_deliveries d ON d.recommendation_id = r.id
     LEFT JOIN inbox_reactions ir ON ir.delivery_id = d.id
     WHERE r.user_id = ? AND r.status = 'active'
     GROUP BY r.id
     ORDER BY r.created_at DESC"
);
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$tagStmt = $pdo->prepare(
    'SELECT label FROM seed_reach_tags
     WHERE recommendation_id = ? AND is_published = 1
     ORDER BY sort_order LIMIT 3'
);
$commentStmt = $pdo->prepare(
    "SELECT ir.comment
     FROM inbox_deliveries d
     JOIN inbox_reactions ir ON ir.delivery_id = d.id
     WHERE d.recommendation_id = ?
       AND ir.reaction_type IN ('reached', 'unsure')
       AND ir.comment IS NOT NULL AND ir.comment <> ''
     ORDER BY ir.created_at DESC LIMIT 2"
);

$pageTitle = '紹介した動画への反応';
$currentPage = 'mypage';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <p class="eyebrow">紹介した動画への反応</p>
    <h1>紹介した動画の感想を見る</h1>
    <p>3人以上から感想が集まると、個人が特定されない形でコメントを確認できます。</p>
</section>
<section class="section-pad">
<?php if (!$items): ?>
    <div class="empty-state card"><h2>確認できる感想はまだありません</h2><p>紹介した動画に3人以上から感想が集まると、ここに表示されます。</p></div>
<?php else: ?>
    <div class="reach-grid">
    <?php foreach ($items as $item): ?>
        <article class="card reach-card">
            <img src="<?= h(youtube_thumbnail_url($item['youtube_video_id'])) ?>" alt="">
            <div class="reach-head"><span class="type-badge"><?= h(recommendation_type_label($item['recommendation_type'])) ?></span><?php if ($item['has_echo']): ?><span class="echoed-badge">別の人も紹介しました</span><?php endif; ?></div>
            <h2><?= h($item['title']) ?></h2><p class="artist-name"><?= h($item['artist_name']) ?></p>
            <?php if ((int)$item['response_count'] < SEED_REACH_MIN_RESPONSES): ?>
                <div class="collecting"><span>◌</span><strong>感想を集計中です</strong><p>3人以上から感想が集まると、コメントを表示します。</p></div>
            <?php else: ?>
                <?php
                $tagStmt->execute([$item['id']]);
                $tags = $tagStmt->fetchAll(PDO::FETCH_COLUMN);
                $commentStmt->execute([$item['id']]);
                $comments = $commentStmt->fetchAll(PDO::FETCH_COLUMN);
                ?>
                <div class="tag-row">
                    <?php if ($tags): foreach ($tags as $tag): ?><span class="tag"><?= h($tag) ?></span><?php endforeach; else: ?><span class="tag">感想が届きました</span><?php endif; ?>
                </div>
                <?php if ($comments): ?>
                    <div class="anonymous-comments">
                    <?php foreach ($comments as $comment): ?><blockquote><p><?= h($comment) ?></p><cite>動画を見た利用者</cite></blockquote><?php endforeach; ?>
                    </div>
                <?php else: ?><p class="muted">公開できる匿名コメントはまだありません。</p><?php endif; ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
