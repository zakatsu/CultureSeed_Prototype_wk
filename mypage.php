<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
$userId = (int)$user['id'];
$stmt = $pdo->prepare(
    "SELECT a.name, a.fandom_name, uar.status
     FROM user_artist_relations uar
     JOIN artists a ON a.id = uar.artist_id
     WHERE uar.user_id = ? AND uar.status = 'active'
     ORDER BY uar.status, a.name"
);
$stmt->execute([$userId]);
$artists = $stmt->fetchAll();
$playlist = get_cross_fandom_playlist($pdo, $userId, 8);
$giveArtist = null;
if ($user['give_artist_id']) {
    $stmt = $pdo->prepare('SELECT name FROM artists WHERE id = ?');
    $stmt->execute([(int)$user['give_artist_id']]);
    $giveArtist = $stmt->fetchColumn() ?: null;
}

$pageTitle = 'マイページ';
$currentPage = 'mypage';
require __DIR__ . '/includes/header.php';
?>
<div class="mypage-shell">
<section class="compact-profile">
    <article class="profile-summary-card">
        <div class="profile-avatar"><?= h(mb_substr($user['nickname'], 0, 1)) ?></div>
        <div class="profile-copy">
            <h2><?= h($user['nickname']) ?></h2>
            <div class="profile-relation-row">
                <span>応援中</span>
                <div class="profile-artist-list">
                    <?php if (!$artists): ?><b>特定の推しなし</b><?php endif; ?>
                <?php foreach ($artists as $artist): ?>
                    <b><?= h($artist['name']) ?></b>
                <?php endforeach; ?>
                </div>
                <?php if ($giveArtist): ?><i>GIVE還元先：<?= h($giveArtist) ?></i><?php endif; ?>
            </div>
        </div>
        <a class="btn btn-secondary" href="fan_relation.php">応援アーティストを変更</a>
    </article>
    <p class="profile-note">応援アーティストと、今シーズン特に応援するアーティストは、いつでも変更できます。変更内容は保存後すぐに反映されます。</p>
</section>

<section id="playlist" class="mypage-playlist">
    <div class="shelf-heading">
        <div>
            <h2>クロスファンダム・プレイリスト</h2>
            <p>あなたを起点に、3つの流れが混ざり合う場所。誰かがくれた曲、あなたが渡した曲、推しの文化圏の曲が、ひとつの流れになります。</p>
        </div>
    </div>
    <div class="playlist-legend">
        <span><i class="source-dot source-favorite"></i>推しファンダムの曲</span>
        <span><i class="source-dot source-supporters"></i>推しを推薦してくれた人の曲</span>
        <span><i class="source-dot source-mine"></i>あなたが薦めた曲</span>
    </div>
    <?php if (!$playlist): ?>
        <div class="empty-state card"><h2>プレイリストはこれから育ちます</h2><p>動画を他薦したり、別の人があなたの推しを紹介すると楽曲が追加されます。</p><a class="btn btn-primary" href="index.php#give">動画を他薦する</a></div>
    <?php else: ?>
        <div class="playlist-panel">
            <header class="playlist-panel-header">
                <div class="playlist-cover">▶</div>
                <div><h3>わたしの循環プレイリスト</h3><p>全<?= count($playlist) ?>曲｜3つの流れから構成</p></div>
                <div class="playlist-panel-actions">
                    <a class="btn btn-primary" href="<?= h(youtube_url($playlist[0]['youtube_video_id'])) ?>" target="_blank" rel="noopener">YouTubeで開く</a>
                    <a class="btn btn-secondary" href="index.php#give">曲を追加する</a>
                </div>
            </header>
            <ol class="playlist-list">
                <?php foreach ($playlist as $index => $video):
                    $sourceClass = str_contains($video['source_label'], '推しファンダム') ? 'source-favorite'
                        : (str_contains($video['source_label'], '自分') ? 'source-mine' : 'source-supporters');
                ?>
                    <li>
                        <span class="track-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <i class="source-dot <?= h($sourceClass) ?>"></i>
                        <img src="<?= h(youtube_thumbnail_url($video['youtube_video_id'])) ?>" alt="">
                        <div class="track-copy"><h3><?= h($video['title']) ?></h3><p><?= h($video['artist_name']) ?></p></div>
                        <span class="source-pill"><?= h($video['source_label']) ?></span>
                        <a class="track-play" href="<?= h(youtube_url($video['youtube_video_id'])) ?>" target="_blank" rel="noopener" aria-label="<?= h($video['title']) ?>をYouTubeで再生">▶</a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>
</section>

<section class="mypage-links">
    <a class="home-action-card" href="activity.php"><span>利用履歴</span><strong>見た動画と感想を確認する</strong><p>保存した評価や、他薦後に届いた反応を確認できます。</p></a>
    <a class="home-action-card" href="my_seeds.php"><span>他薦管理</span><strong>自分が紹介した動画を管理する</strong><p>紹介コメントの編集や、紹介履歴の削除ができます。</p></a>
</section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
