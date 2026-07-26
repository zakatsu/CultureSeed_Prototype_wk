<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
$stmt = $pdo->prepare(
    "SELECT r.id, r.recommendation_type, r.comment, r.status, r.created_at,
            v.title, v.youtube_video_id, a.name AS artist_name,
            GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR '・') AS categories
     FROM recommendations r
     JOIN videos v ON v.id = r.video_id
     JOIN artists a ON a.id = v.artist_id
     LEFT JOIN recommendation_categories rc ON rc.recommendation_id = r.id
     LEFT JOIN categories c ON c.id = rc.category_id
     WHERE r.user_id = ?
     GROUP BY r.id
     ORDER BY r.created_at DESC"
);
$stmt->execute([$user['id']]);
$recommendations = $stmt->fetchAll();

$pageTitle = '紹介した動画';
$currentPage = 'mypage';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <p class="eyebrow">紹介した動画</p>
    <h1>自分が紹介した動画を管理する</h1>
    <p>カテゴリとコメントの編集、履歴からの削除ができます。動画情報は変更できません。</p>
</section>
<section class="section-pad">
<?php if (!$recommendations): ?>
    <div class="empty-state card"><h2>紹介した動画はまだありません</h2><p>おすすめしたい動画が見つかった時に紹介できます。</p><a class="btn btn-primary" href="index.php#give">動画を他薦する</a></div>
<?php else: ?>
    <div class="history-list">
    <?php foreach ($recommendations as $item): ?>
        <article class="history-item card <?= $item['status'] === 'deleted' ? 'is-deleted' : '' ?>">
            <img src="<?= h(youtube_thumbnail_url($item['youtube_video_id'])) ?>" alt="" loading="lazy">
            <div class="history-copy">
                <div><span class="type-badge"><?= h(recommendation_type_label($item['recommendation_type'])) ?></span><time><?= h(date('Y.m.d', strtotime($item['created_at']))) ?></time></div>
                <h2><?= h($item['title']) ?></h2>
                <p class="artist-name"><?= h($item['artist_name']) ?></p>
                <p><?= $item['comment'] ? h($item['comment']) : 'コメントなし' ?></p>
                <div class="tag-row">
                    <?php if ($item['categories']): foreach (explode('・', $item['categories']) as $tag): ?><span class="tag"><?= h($tag) ?></span><?php endforeach; else: ?><span class="muted">カテゴリなし</span><?php endif; ?>
                    <?php if ($item['status'] === 'deleted'): ?><span class="status-badge">削除済み</span><?php endif; ?>
                </div>
            </div>
            <?php if ($item['status'] === 'active'): ?>
                <div class="history-actions">
                    <a class="btn btn-secondary" href="recommend_edit.php?id=<?= (int)$item['id'] ?>">編集</a>
                    <form action="recommend_delete.php" method="post" data-confirm="この動画を紹介履歴から削除します。元に戻せませんが、よろしいですか？">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                        <button class="btn btn-danger" type="submit">削除</button>
                    </form>
                </div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
