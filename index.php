<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
$userId = (int)$user['id'];
$preferredId = isset($_GET['recommendation_id']) ? (int)$_GET['recommendation_id'] : null;
$forceNew = isset($_GET['new']) && $_GET['new'] === '1';
$watchDelivery = isset($_GET['watch']) && $_GET['watch'] === '1';

$delivery = null;
if (!$forceNew) {
    $delivery = get_unreacted_delivery($pdo, $userId, $preferredId);
}
if (!$delivery) {
    $candidate = get_next_inbox_candidate($pdo, $userId, $preferredId);
    if ($candidate) {
        $delivery = deliver_candidate($pdo, $userId, $candidate);
    }
}

$categories = get_categories($pdo);
$selectedDeliveryId = isset($_GET['delivery_id']) ? (int)$_GET['delivery_id'] : 0;
$stmt = $pdo->prepare(
    "SELECT d.id AS delivery_id, v.title, v.youtube_video_id, a.name AS artist_name
     FROM inbox_deliveries d
     JOIN inbox_reactions ir ON ir.delivery_id = d.id AND ir.reaction_type = 'reached'
     JOIN recommendations source ON source.id = d.recommendation_id AND source.status = 'active'
     JOIN videos v ON v.id = source.video_id AND v.status = 'active'
     JOIN artists a ON a.id = v.artist_id
     LEFT JOIN recommendations echo ON echo.source_delivery_id = d.id
     WHERE d.user_id = ? AND echo.id IS NULL
     ORDER BY ir.updated_at DESC"
);
$stmt->execute([$userId]);
$echoCandidates = $stmt->fetchAll();

$pageTitle = '他薦登録';
$currentPage = 'recommend';
require __DIR__ . '/includes/header.php';
?>
<section class="figma-page-heading">
    <p class="eyebrow">RECOMMEND</p>
    <h1>他薦登録</h1>
    <p>届いたおすすめを見るか選び、感想を保存できます。あなたからのおすすめも同じ画面で登録できます。</p>
</section>

<nav class="section-nav section-pad compact-pad" aria-label="このページの内容">
    <a href="#received">おすすめを受け取る</a>
    <a href="#give">動画を他薦する</a>
    <?php if ($echoCandidates): ?><a href="#echo">見た動画を再紹介する</a><?php endif; ?>
</nav>

<section id="received" class="section-pad recommend-section">
    <div class="content-heading">
        <div><p class="eyebrow">おすすめを受け取る</p><h2>あなたの推しとは別のファンダムから届いた動画</h2></div>
    </div>
    <?php if (!$delivery): ?>
        <div class="empty-state card">
            <span class="empty-mark">○</span>
            <h2>現在受け取れる動画がありません</h2>
            <p>新しい動画が登録されると、ここに表示されます。先にあなたのおすすめを登録することもできます。</p>
            <a class="btn btn-primary" href="#give">動画を他薦する</a>
        </div>
    <?php else: ?>
        <article class="inbox-card card">
            <div class="inbox-context">
                <div>
                    <span class="context-label">おすすめした人のコメント</span>
                    <h2><?= h($delivery['delivery_reason']) ?></h2>
                    <p><?= $delivery['comment'] ? '「' . h($delivery['comment']) . '」' : 'この動画をおすすめとして受け取りました。' ?></p>
                </div>
                <span class="type-badge"><?= h(recommendation_type_label($delivery['recommendation_type'])) ?></span>
            </div>

            <?php if (!$watchDelivery): ?>
                <div class="inbox-decision">
                    <img src="<?= h(youtube_thumbnail_url($delivery['youtube_video_id'])) ?>" alt="<?= h($delivery['title']) ?>のサムネイル">
                    <div>
                        <span class="eyebrow">まず視聴するか選択</span>
                        <h3><?= h($delivery['title']) ?></h3>
                        <p><?= h($delivery['artist_name']) ?></p>
                        <?php if ($delivery['categories']): ?><span class="tag"><?= h($delivery['categories']) ?></span><?php endif; ?>
                        <div class="form-actions">
                            <a class="btn btn-primary" href="index.php?recommendation_id=<?= (int)$delivery['recommendation_id'] ?>&amp;watch=1#received">この動画を見る</a>
                            <form action="inbox_react.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                                <input type="hidden" name="delivery_id" value="<?= (int)$delivery['delivery_id'] ?>">
                                <input type="hidden" name="reaction_type" value="skipped">
                                <input type="hidden" name="next_action" value="skip">
                                <button class="btn btn-secondary" type="submit">今回は見ない</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="video-frame">
                    <iframe src="<?= h(youtube_embed_url($delivery['youtube_video_id'])) ?>" title="<?= h($delivery['title']) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
                <div class="video-meta">
                    <div><h3><?= h($delivery['title']) ?></h3><p><?= h($delivery['artist_name']) ?></p></div>
                    <?php if ($delivery['categories']): ?><span class="tag"><?= h($delivery['categories']) ?></span><?php endif; ?>
                </div>
                <form action="inbox_react.php" method="post" class="reaction-form">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="delivery_id" value="<?= (int)$delivery['delivery_id'] ?>">
                    <fieldset>
                        <legend>見た感想を選ぶ</legend>
                        <div class="reaction-options">
                            <label><input type="radio" name="reaction_type" value="reached" required><span><strong>よかった</strong><small>気に入ったところがあった</small></span></label>
                            <label><input type="radio" name="reaction_type" value="unsure"><span><strong>まだ分からない</strong><small>もう少し見てみたい</small></span></label>
                            <label><input type="radio" name="reaction_type" value="not_for_me"><span><strong>今回は合わなかった</strong><small>今の好みとは違った</small></span></label>
                        </div>
                    </fieldset>
                    <label class="field">
                        <span>任意コメント <small><b data-count-for="reaction-comment">0</b> / 200</small></span>
                        <textarea id="reaction-comment" name="comment" maxlength="200" rows="3" placeholder="感じたことを、必要なときだけ。"></textarea>
                    </label>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit" name="next_action" value="save">感想を保存して次を見る</button>
                        <button class="btn btn-secondary" type="submit" name="next_action" value="echo">よかったので再紹介する</button>
                    </div>
                    <p class="form-help">再紹介は「よかった」を選んだ場合だけ利用できます。紹介コメントは保存後に入力します。</p>
                </form>
            <?php endif; ?>
        </article>
    <?php endif; ?>
</section>

<section id="give" class="section-pad give-registration">
    <div class="content-heading">
        <div><p class="eyebrow">GIVE・能動的な他薦</p><h2>おすすめしたい動画を登録する</h2><p>公式YouTube動画と、おすすめする理由を登録します。</p></div>
        <a class="text-link" href="my_seeds.php">自分の登録を管理する</a>
    </div>
    <form class="card seed-card give-form" action="recommend_create.php" method="post" data-seed-form>
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="recommendation_type" value="SEED">
        <label class="field"><span>YouTube動画URL <em>必須</em></span><input type="url" name="youtube_url" required data-youtube-url placeholder="https://youtube.com/watch?v=..."></label>
        <div class="video-placeholder" data-youtube-preview><span>▶</span><p>URLを入力すると動画を確認できます</p></div>
        <div class="two-fields">
            <label class="field"><span>動画タイトル <em>必須</em></span><input type="text" name="title" maxlength="100" required></label>
            <label class="field"><span>アーティスト／チャンネル <em>必須</em></span><input type="text" name="artist_name" maxlength="100" required></label>
        </div>
        <fieldset class="chip-field"><legend>おすすめするポイント（複数選択可）</legend><div class="chip-row"><?php render_category_checkboxes($categories); ?></div></fieldset>
        <label class="field"><span>おすすめコメント（任意） <small><b data-count-for="seed-comment">0</b> / 200</small></span><textarea id="seed-comment" name="comment" maxlength="200" rows="3" placeholder="どんなところがおすすめか入力してください。"></textarea></label>
        <label class="confirm-check"><input type="checkbox" name="official_confirmed" value="1" required><span>公式または権利者が公開した動画であることを確認しました。</span></label>
        <button class="btn btn-primary btn-block" type="submit">この動画を他薦する</button>
    </form>
</section>

<?php if ($echoCandidates): ?>
<section id="echo" class="section-pad echo-registration">
    <div class="content-heading"><div><p class="eyebrow">再紹介</p><h2>「よかった」動画を次の人へ渡す</h2></div></div>
    <form class="card echo-card give-form" action="recommend_create.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="recommendation_type" value="ECHO">
        <label class="field">
            <span>受け取った動画 <em>必須</em></span>
            <select name="delivery_id" required>
                <option value="">選択してください</option>
                <?php foreach ($echoCandidates as $candidate): ?>
                    <option value="<?= (int)$candidate['delivery_id'] ?>" <?= $selectedDeliveryId === (int)$candidate['delivery_id'] ? 'selected' : '' ?>><?= h($candidate['title']) ?> — <?= h($candidate['artist_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <fieldset class="chip-field"><legend>おすすめするポイント（複数選択可）</legend><div class="chip-row"><?php render_category_checkboxes($categories); ?></div></fieldset>
        <label class="field"><span>おすすめコメント（任意） <small><b data-count-for="echo-comment">0</b> / 200</small></span><textarea id="echo-comment" name="comment" maxlength="200" rows="3"></textarea></label>
        <button class="btn btn-primary btn-block" type="submit">この動画を再紹介する</button>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
