<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_login($pdo);
$artists = $pdo->query('SELECT id, name, fandom_name, genre FROM artists ORDER BY name')->fetchAll();
$stmt = $pdo->prepare("SELECT artist_id, status, removal_effective_season FROM user_artist_relations WHERE user_id = ? AND status = 'active'");
$stmt->execute([$user['id']]);
$relations = [];
foreach ($stmt->fetchAll() as $relation) {
    $relations[(int)$relation['artist_id']] = $relation;
}
$old = consume_old_input();
$selectedArtists = isset($old['artist_ids']) && is_array($old['artist_ids'])
    ? array_map('intval', $old['artist_ids'])
    : array_keys(array_filter($relations, fn($r) => $r['status'] === 'active'));
$noArtist = array_key_exists('no_artist', $old)
    ? (bool)$old['no_artist']
    : (!$selectedArtists && $user['fan_state'] === 'none');
$giveArtistId = isset($old['give_artist_id'])
    ? (int)$old['give_artist_id']
    : (int)($user['give_artist_id'] ?? 0);
if ($giveArtistId > 0 && !in_array($giveArtistId, $selectedArtists, true)) {
    $giveArtistId = 0;
}

$isEdit = (bool)$user['onboarding_completed'];
$pageTitle = $isEdit ? '応援アーティスト設定' : 'はじめの設定';
$currentPage = $isEdit ? 'mypage' : '';
require __DIR__ . '/includes/header.php';
?>
<section class="onboarding-shell">
    <header class="onboarding-heading">
        <p class="eyebrow"><?= $isEdit ? 'ARTIST SETTINGS' : 'WELCOME TO CULTURE SEED' ?></p>
        <h1>応援しているアーティストを選ぶ</h1>
        <p>複数選択できます。まだ決まっていない場合は、選ばずに探索から始められます。</p>
    </header>

    <form action="fan_relation_save.php" method="post" data-fan-form>
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <label class="artist-search">
            <span aria-hidden="true">⌕</span>
            <input type="search" placeholder="アーティスト名・ファンダム名で検索" data-artist-search>
        </label>

        <div class="artist-grid onboarding-artists" data-artist-list>
            <?php foreach ($artists as $artist): $artistId = (int)$artist['id']; ?>
                <label class="artist-option" data-artist-search-text="<?= h(mb_strtolower($artist['name'] . ' ' . ($artist['fandom_name'] ?? ''))) ?>">
                    <input type="checkbox" name="artist_ids[]" value="<?= $artistId ?>" <?= in_array($artistId, $selectedArtists, true) ? 'checked' : '' ?>>
                    <span class="artist-avatar"><?= h(mb_substr($artist['name'], 0, 1)) ?></span>
                    <span><strong><?= h($artist['name']) ?></strong><small><?= h($artist['fandom_name'] ?: $artist['genre'] ?: 'Artist') ?></small></span>
                </label>
            <?php endforeach; ?>
        </div>

        <label class="no-artist-option">
            <input type="checkbox" name="no_artist" value="1" <?= $noArtist ? 'checked' : '' ?>>
            <span><strong>特定の推しはいない</strong><small>発見だけを楽しむ</small></span>
        </label>

        <details class="give-settings" <?= $giveArtistId ? 'open' : '' ?>>
            <summary>今シーズン、特に応援するアーティストを設定（任意）</summary>
            <p>上で選択したアーティストから1組だけ設定できます。シーズン中も変更できます。</p>
            <p class="give-benefit-copy">あなたが他薦に貢献すればするほど、選んだアーティストにベネフィットが返ってきます。</p>
            <select name="give_artist_id" data-give-artist-select>
                <option value="0">設定しない</option>
                <?php foreach ($artists as $artist): $artistId = (int)$artist['id']; ?>
                    <option value="<?= $artistId ?>"
                            data-artist-id="<?= $artistId ?>"
                            <?= in_array($artistId, $selectedArtists, true) ? '' : 'hidden disabled' ?>
                            <?= $giveArtistId === $artistId ? 'selected' : '' ?>><?= h($artist['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </details>

        <p class="note">登録したアーティストの作品は、おすすめ受取と他薦の候補から除外されます。追加・変更・解除は保存後すぐに反映されます。</p>
        <button class="btn btn-primary btn-block onboarding-submit" type="submit"><?= $isEdit ? '設定を更新する' : 'はじめる' ?></button>
    </form>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-artist-search]');
    const options = document.querySelectorAll('[data-artist-search-text]');
    const noArtist = document.querySelector('input[name="no_artist"]');
    const artistInputs = document.querySelectorAll('input[name="artist_ids[]"]');
    const giveSelect = document.querySelector('[data-give-artist-select]');
    const updateGiveOptions = () => {
        if (!giveSelect) return;
        const selectedIds = new Set([...artistInputs].filter(input => input.checked).map(input => input.value));
        giveSelect.querySelectorAll('option[data-artist-id]').forEach(option => {
            const available = selectedIds.has(option.dataset.artistId);
            option.hidden = !available;
            option.disabled = !available;
        });
        if (giveSelect.selectedOptions[0]?.disabled) giveSelect.value = '0';
    };
    search?.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase('ja');
        options.forEach(option => option.hidden = !option.dataset.artistSearchText.includes(query));
    });
    artistInputs.forEach(input => input.addEventListener('change', () => {
        if (input.checked && noArtist) noArtist.checked = false;
        updateGiveOptions();
    }));
    noArtist?.addEventListener('change', () => {
        if (noArtist.checked) artistInputs.forEach(input => input.checked = false);
        updateGiveOptions();
    });
    updateGiveOptions();
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
