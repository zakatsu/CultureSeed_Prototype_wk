<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT r.*, v.title, v.youtube_video_id, a.name AS artist_name
     FROM recommendations r
     JOIN videos v ON v.id = r.video_id
     JOIN artists a ON a.id = v.artist_id
     WHERE r.id = ? AND r.user_id = ? AND r.status = 'active'"
);
$stmt->execute([$id, $user['id']]);
$recommendation = $stmt->fetch();
if (!$recommendation) {
    http_response_code(404);
    exit('編集できる紹介履歴が見つかりません。');
}
$stmt = $pdo->prepare('SELECT category_id FROM recommendation_categories WHERE recommendation_id = ?');
$stmt->execute([$id]);
$selected = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
$categories = get_categories($pdo);

$pageTitle = '紹介した動画を編集';
$currentPage = 'mypage';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero compact-hero">
    <p class="eyebrow">紹介した動画を編集</p>
    <h1>カテゴリとコメントを変更する</h1>
    <p>動画情報は変えず、紹介時に選んだカテゴリとコメントだけを更新できます。</p>
</section>
<section class="section-pad narrow-section">
    <form class="card edit-card" action="recommend_update.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="readonly-video">
            <img src="<?= h(youtube_thumbnail_url($recommendation['youtube_video_id'])) ?>" alt="">
            <div><span class="type-badge"><?= h(recommendation_type_label($recommendation['recommendation_type'])) ?></span><h2><?= h($recommendation['title']) ?></h2><p><?= h($recommendation['artist_name']) ?></p></div>
        </div>
        <fieldset class="chip-field"><legend>カテゴリ</legend><div class="chip-row"><?php render_category_checkboxes($categories, $selected); ?></div></fieldset>
        <label class="field"><span>コメント <small><b data-count-for="edit-comment"><?= text_length((string)$recommendation['comment']) ?></b> / 200</small></span><textarea id="edit-comment" name="comment" maxlength="200" rows="5"><?= h($recommendation['comment']) ?></textarea></label>
        <div class="form-actions"><button class="btn btn-primary" type="submit">更新する</button><a class="btn btn-secondary" href="my_seeds.php">戻る</a></div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
