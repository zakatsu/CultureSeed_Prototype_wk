<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_user($pdo);

$categories = [
    'dance' => 'ダンス',
    'vocal' => '歌唱力',
    'creation' => '創作',
    'expression' => '表現・演技力',
    'idol' => 'アイドル性',
];
$selectedCode = (string)($_GET['category'] ?? 'dance');
if (!isset($categories[$selectedCode])) $selectedCode = 'dance';
$selectedName = $categories[$selectedCode];
$view = (string)($_GET['view'] ?? 'list');
if (!in_array($view, ['list', 'bracket'], true)) $view = 'list';

$sets = [
    'dance' => [
        ['God\'s Menu', 'Stray Kids', 'DISCOVERY'], ['Supernova', 'aespa', 'DISCOVERY'],
        ['Super Shy', 'NewJeans', 'DISCOVERY'], ['DDU-DU DDU-DU', 'BLACKPINK', 'DISCOVERY'],
        ['LOVE DIVE', 'IVE', 'GIVE'], ['ANTIFRAGILE', 'LE SSERAFIM', 'GIVE'],
        ['HOT', 'SEVENTEEN', 'GIVE'], ['Dynamite', 'BTS', 'GIVE'],
    ],
    'vocal' => [
        ['Dynamite', 'BTS', 'DISCOVERY'], ['Shut Down', 'BLACKPINK', 'DISCOVERY'],
        ['I AM', 'IVE', 'DISCOVERY'], ['Ditto', 'NewJeans', 'DISCOVERY'],
        ['Drama', 'aespa', 'GIVE'], ['Cover Me', 'Stray Kids', 'GIVE'],
        ['EASY', 'LE SSERAFIM', 'GIVE'], ['God of Music', 'SEVENTEEN', 'GIVE'],
    ],
    'creation' => [
        ['Supernova', 'aespa', 'DISCOVERY'], ['God\'s Menu', 'Stray Kids', 'DISCOVERY'],
        ['Ditto', 'NewJeans', 'DISCOVERY'], ['Blood Sweat & Tears', 'BTS', 'DISCOVERY'],
        ['Accendio', 'IVE', 'GIVE'], ['Chill Kill', 'Red Velvet', 'GIVE'],
        ['Maestro', 'SEVENTEEN', 'GIVE'], ['ANTIFRAGILE', 'LE SSERAFIM', 'GIVE'],
    ],
    'expression' => [
        ['Black Swan', 'BTS', 'DISCOVERY'], ['Drama', 'aespa', 'DISCOVERY'],
        ['LOVE DIVE', 'IVE', 'DISCOVERY'], ['LALALALA', 'Stray Kids', 'DISCOVERY'],
        ['ETA', 'NewJeans', 'GIVE'], ['Shut Down', 'BLACKPINK', 'GIVE'],
        ['EASY', 'LE SSERAFIM', 'GIVE'], ['Fear', 'SEVENTEEN', 'GIVE'],
    ],
    'idol' => [
        ['Super Shy', 'NewJeans', 'DISCOVERY'], ['Dynamite', 'BTS', 'DISCOVERY'],
        ['After LIKE', 'IVE', 'DISCOVERY'], ['Very Nice', 'SEVENTEEN', 'DISCOVERY'],
        ['Perfect Night', 'LE SSERAFIM', 'GIVE'], ['How You Like That', 'BLACKPINK', 'GIVE'],
        ['CASE 143', 'Stray Kids', 'GIVE'], ['Spicy', 'aespa', 'GIVE'],
    ],
];
$youtubeIds = [
    "God's Menu|Stray Kids" => 'TQTlCHxyuu8',
    'Supernova|aespa' => 'phuiiNCxRMg',
    'Super Shy|NewJeans' => 'ArmDp-zijuc',
    'DDU-DU DDU-DU|BLACKPINK' => 'IHNzOHi8sJs',
    'Dynamite|BTS' => 'gdZLi9oWNZg',
];
function event_video_link(string $title, string $artist, array $youtubeIds): string
{
    $key = $title . '|' . $artist;
    return isset($youtubeIds[$key])
        ? youtube_url($youtubeIds[$key])
        : 'https://www.youtube.com/results?search_query=' . rawurlencode($artist . ' ' . $title . ' official');
}
function event_video_thumb(string $title, string $artist, array $youtubeIds): ?string
{
    $key = $title . '|' . $artist;
    return isset($youtubeIds[$key]) ? youtube_thumbnail_url($youtubeIds[$key]) : null;
}

$quarterfinals = $sets[$selectedCode];
$semifinals = [$quarterfinals[0], $quarterfinals[2], $quarterfinals[4], $quarterfinals[6]];
$finals = [$semifinals[0], $semifinals[2]];
$winner = $finals[0];
$rounds = [
    '準々決勝・8作品' => $quarterfinals,
    '準決勝・4作品' => $semifinals,
    '決勝・2作品' => $finals,
    '部門選出' => [$winner],
];
$discoveryEntries = array_merge(
    array_values(array_filter($quarterfinals, fn($entry) => $entry[2] === 'DISCOVERY')),
    [['LALALALA', 'Stray Kids', 'DISCOVERY'], ['Drama', 'aespa', 'DISCOVERY'], ['ETA', 'NewJeans', 'DISCOVERY'], ['Shut Down', 'BLACKPINK', 'DISCOVERY']]
);
$giveEntries = array_merge(
    array_values(array_filter($quarterfinals, fn($entry) => $entry[2] === 'GIVE')),
    [['I AM', 'IVE', 'GIVE'], ['EASY', 'LE SSERAFIM', 'GIVE'], ['Maestro', 'SEVENTEEN', 'GIVE'], ['Black Swan', 'BTS', 'GIVE']]
);

$pageTitle = 'イベント';
$currentPage = 'events';
require __DIR__ . '/includes/header.php';
?>
<section class="event-shell">
    <article class="event-banner">
        <div><p>開催中のイベント</p><h1>2026 Q3 カテゴリ・トーナメント</h1><span>7/1–9/30｜5つのカテゴリで、発見とGIVEの熱量を称える</span></div>
        <a href="#event-content">参加状況を見る</a>
    </article>

    <header class="event-heading" id="event-content">
        <div><p class="eyebrow">QUARTERLY TOURNAMENTS ── 2026 Q3</p><h2>四半期カテゴリ・トーナメント</h2><p>カテゴリごとに独立して選出します。順位ではなく、それぞれの良さを記録に残します。</p></div>
        <nav class="event-view-switch" aria-label="イベント表示">
            <a class="<?= $view === 'list' ? 'is-active' : '' ?>" href="?view=list&amp;category=<?= h($selectedCode) ?>">対象リスト</a>
            <a class="<?= $view === 'bracket' ? 'is-active' : '' ?>" href="?view=bracket&amp;category=<?= h($selectedCode) ?>">トーナメント表</a>
        </nav>
    </header>

    <nav class="event-category-tabs" aria-label="カテゴリ">
        <?php foreach ($categories as $code => $name): ?>
            <a class="<?= $code === $selectedCode ? 'is-active' : '' ?>" href="?view=<?= h($view) ?>&amp;category=<?= h($code) ?>"><?= h($name) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($view === 'list'): ?>
        <div class="event-candidate-columns">
            <?php foreach ([['DISCOVERY 部門', $discoveryEntries], ['GIVE 部門', $giveEntries]] as [$heading, $entries]): ?>
                <section class="event-candidate-panel">
                    <h3><?= h($heading) ?> <span><?= count($entries) ?>枠</span></h3>
                    <ol>
                        <?php foreach ($entries as $index => [$title, $artist, $source]): $thumb = event_video_thumb($title, $artist, $youtubeIds); ?>
                            <li>
                                <span class="candidate-rank"><?= $index + 1 ?></span>
                                <a class="candidate-thumb" href="<?= h(event_video_link($title, $artist, $youtubeIds)) ?>" target="_blank" rel="noopener">
                                    <?php if ($thumb): ?><img src="<?= h($thumb) ?>" alt=""><?php else: ?><span>▶</span><?php endif; ?>
                                </a>
                                <div><strong><?= h($title) ?></strong><small><?= h($artist) ?></small></div>
                                <a class="candidate-play" href="<?= h(event_video_link($title, $artist, $youtubeIds)) ?>" target="_blank" rel="noopener">YouTube ↗</a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <section class="event-bracket-section">
            <div class="tournament-heading"><div><h2><?= h($selectedName) ?>部門</h2><p>候補作品から部門選出まで</p></div><span class="status-badge">開催中</span></div>
            <div class="bracket">
                <?php foreach ($rounds as $roundName => $entries): ?>
                    <section class="bracket-round">
                        <h3><?= h($roundName) ?></h3>
                        <div class="bracket-cards">
                            <?php foreach ($entries as $index => [$title, $artist, $source]): ?>
                                <a class="bracket-card <?= count($entries) === 1 ? 'is-winner' : '' ?>"
                                   href="<?= h(event_video_link($title, $artist, $youtubeIds)) ?>" target="_blank" rel="noopener">
                                    <span class="slot-number"><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <div><strong><?= h($title) ?></strong><small><?= h($artist) ?></small></div>
                                    <b><?= $source === 'GIVE' ? 'GIVE' : 'DISCOVERY' ?> · 再生 ↗</b>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
    <p class="event-note">結果は各シーズン終了後に固定掲載され、過去シーズンの記録として残ります。</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
