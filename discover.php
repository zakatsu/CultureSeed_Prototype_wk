<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
$userId = (int)$user['id'];

$allVideos = $pdo->query(
    "SELECT v.id, v.artist_id, v.youtube_video_id, v.title, v.view_count_demo, a.name AS artist_name
     FROM videos v JOIN artists a ON a.id = v.artist_id
     WHERE v.status = 'active' ORDER BY v.id"
)->fetchAll();
$categoryNames = ['ダンス', '歌唱力', '創作', '表現・演技力', 'アイドル性'];
$seasonPicks = [];
foreach (array_slice($allVideos, 0, 5) as $index => $video) {
    $video['metric'] = $categoryNames[$index] ?? 'シーズン選出';
    $seasonPicks[] = $video;
}

$baseSelect = "SELECT v.id, v.artist_id, v.youtube_video_id, v.title, v.view_count_demo, a.name AS artist_name,
                      SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END) AS weighted_score,
                      COUNT(DISTINCT uar.artist_id) AS fandom_count,
                      MAX(r.created_at) AS latest_recommendation
               FROM recommendations r
               JOIN videos v ON v.id = r.video_id AND v.status = 'active'
               JOIN artists a ON a.id = v.artist_id
               LEFT JOIN user_artist_relations uar ON uar.user_id = r.user_id AND uar.status = 'active'
               WHERE r.status = 'active'";
$crossFandom = $pdo->query(
    $baseSelect . " GROUP BY v.id
     ORDER BY COUNT(DISTINCT uar.artist_id) DESC,
              SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END) DESC
     LIMIT 8"
)->fetchAll();
foreach ($crossFandom as &$video) $video['metric'] = (int)$video['fandom_count'] . 'ファンダムから';
unset($video);

$hiddenGems = $pdo->query(
    $baseSelect . " GROUP BY v.id
     ORDER BY SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END)
              / GREATEST(COALESCE(v.view_count_demo, 1), 1) DESC
     LIMIT 8"
)->fetchAll();
foreach ($hiddenGems as &$video) $video['metric'] = 'Hidden Gem';
unset($video);

$rising = $pdo->query(
    $baseSelect . " AND r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     GROUP BY v.id ORDER BY MAX(r.created_at) DESC,
     SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END) DESC LIMIT 8"
)->fetchAll();
foreach ($rising as &$video) $video['metric'] = '今週上昇中';
unset($video);

$stmt = $pdo->prepare('SELECT video_id, decision FROM discovery_decisions WHERE user_id = ?');
$stmt->execute([$userId]);
$decisions = [];
foreach ($stmt->fetchAll() as $decision) {
    $decisions[(int)$decision['video_id']] = $decision['decision'];
}
$excludedArtistIds = get_excluded_artist_ids($pdo, $userId);

function render_discovery_shelf(array $videos, array $decisions, array $excludedArtistIds): void
{
    if (!$videos) {
        echo '<p class="empty-row">この条件に合う動画はまだありません。</p>';
        return;
    }
    echo '<div class="discover-shelf">';
    foreach ($videos as $video) {
        $videoId = (int)$video['id'];
        $decision = $decisions[$videoId] ?? null;
        ?>
        <article class="discover-video-card" id="video-<?= $videoId ?>">
            <div class="video-embed">
                <iframe src="<?= h(youtube_embed_url($video['youtube_video_id'])) ?>"
                        title="<?= h($video['title']) ?> / <?= h($video['artist_name']) ?>"
                        loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
            </div>
            <div class="discover-card-body">
                <span class="metric-pill"><?= h((string)($video['metric'] ?? 'おすすめ')) ?></span>
                <h3><?= h($video['title']) ?></h3>
                <p><?= h($video['artist_name']) ?></p>
                <?php if (in_array((int)$video['artist_id'], $excludedArtistIds, true)): ?>
                    <div class="discover-decision-status">応援登録中のため推薦対象外</div>
                <?php elseif ($decision): ?>
                    <div class="discover-decision-status <?= $decision === 'recommended' ? 'is-recommended' : '' ?>">
                        <?= $decision === 'recommended' ? '推薦済み' : '今回は推薦しない' ?>
                    </div>
                <?php else: ?>
                    <form class="discover-decision-form" action="discover_decide.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="video_id" value="<?= $videoId ?>">
                        <button class="btn btn-primary" name="decision" value="recommend" type="submit">推薦する</button>
                        <button class="btn btn-quiet" name="decision" value="skip" type="submit">今回はしない</button>
                    </form>
                <?php endif; ?>
            </div>
        </article>
        <?php
    }
    echo '</div>';
}

$pageTitle = '探索';
$currentPage = 'discover';
require __DIR__ . '/includes/header.php';
?>
<section class="figma-page-heading">
    <h1>探索</h1>
</section>

<section id="season" class="figma-section">
    <div class="shelf-heading"><div><h2>今シーズンのトップ作品</h2><p>いま最も届いている作品</p></div><a href="tournaments.php?view=list">すべて見る ›</a></div>
    <?php render_discovery_shelf($seasonPicks, $decisions, $excludedArtistIds); ?>
</section>
<section id="cross-fandom" class="figma-section">
    <div class="shelf-heading"><div><h2>Cross-Fandom</h2><p>ファンダムを越えて届いている</p></div><a href="#cross-fandom">すべて見る ›</a></div>
    <?php render_discovery_shelf($crossFandom, $decisions, $excludedArtistIds); ?>
</section>
<section id="hidden-gem" class="figma-section">
    <div class="shelf-heading"><div><h2>Hidden Gem</h2><p>まだ数字は小さいが、繰り返し語られている</p></div><a href="#hidden-gem">すべて見る ›</a></div>
    <?php render_discovery_shelf($hiddenGems, $decisions, $excludedArtistIds); ?>
</section>
<section id="rising" class="figma-section">
    <div class="shelf-heading"><div><h2>Rising</h2><p>直近7日で伸びている</p></div><a href="#rising">すべて見る ›</a></div>
    <?php render_discovery_shelf($rising, $decisions, $excludedArtistIds); ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
