<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_user($pdo);

$select = "SELECT v.id, v.youtube_video_id, v.title, v.view_count_demo, a.name AS artist_name,
                  SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END) AS weighted_score,
                  COUNT(DISTINCT uar.artist_id) AS fandom_count
           FROM recommendations r
           JOIN videos v ON v.id = r.video_id AND v.status = 'active'
           JOIN artists a ON a.id = v.artist_id
           LEFT JOIN user_artist_relations uar ON uar.user_id = r.user_id AND uar.status = 'active'";
$group = ' GROUP BY v.id ';
$weightExpression = "SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END)";
$queries = [
    '再生規模から見つける' => [$select . " WHERE r.status = 'active'" . $group . "ORDER BY $weightExpression / GREATEST(COALESCE(v.view_count_demo, 1), 1) DESC LIMIT 4", '再生規模に対して紹介が多い動画'],
    '幅広いファンから見つける' => [$select . " WHERE r.status = 'active'" . $group . "ORDER BY COUNT(DISTINCT uar.artist_id) DESC, $weightExpression DESC LIMIT 4", '異なる好みの利用者から紹介された動画'],
    '最近の注目から見つける' => [$select . " WHERE r.status = 'active' AND r.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)" . $group . "ORDER BY $weightExpression DESC LIMIT 4", '直近7日で紹介が増えた動画'],
    '紹介数から見つける' => [$select . " WHERE r.status = 'active'" . $group . "ORDER BY $weightExpression DESC LIMIT 4", 'これまでに多く紹介された動画'],
];
$shelves = [];
foreach ($queries as $name => [$sql, $description]) {
    $shelves[$name] = ['description' => $description, 'items' => $pdo->query($sql)->fetchAll()];
}

$pageTitle = '探索・テーマ別';
$currentPage = 'discover';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
    <p class="eyebrow">テーマ別のおすすめ</p>
    <h1>気になるテーマから動画を見つける</h1>
    <p>再生規模、幅広いファンからの紹介、最近の注目度など、4つの見方で動画を探せます。</p>
</section>
<section class="section-pad shelves">
<?php foreach ($shelves as $name => $shelf): ?>
    <section class="shelf">
        <div class="shelf-heading"><div><h2><?= h($name) ?></h2><p><?= h($shelf['description']) ?></p></div><span>横にスクロール →</span></div>
        <?php if (!$shelf['items']): ?><p class="empty-row">この条件に合う動画はまだありません。</p>
        <?php else: ?><div class="video-shelf">
            <?php foreach ($shelf['items'] as $item): ?>
                <article class="video-card">
                    <a href="<?= h(youtube_url($item['youtube_video_id'])) ?>" target="_blank" rel="noopener"><img src="<?= h(youtube_thumbnail_url($item['youtube_video_id'])) ?>" alt=""><span class="play-mark">▶</span></a>
                    <h3><?= h($item['title']) ?></h3><p><?= h($item['artist_name']) ?></p>
                    <span class="metric-pill"><?= $name === '幅広いファンから見つける' ? (int)$item['fandom_count'] . '種類の好みから' : '紹介スコア ' . h(number_format((float)$item['weighted_score'], 1)) ?></span>
                </article>
            <?php endforeach; ?>
        </div><?php endif; ?>
    </section>
<?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
