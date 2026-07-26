<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('fan_relation.php');
}
verify_csrf_token();

$user = require_login($pdo);
$nickname = (string)$user['nickname'];
$artistIds = isset($_POST['artist_ids']) && is_array($_POST['artist_ids'])
    ? array_values(array_unique(array_filter(array_map('intval', $_POST['artist_ids']))))
    : [];
$giveArtistId = (int)($_POST['give_artist_id'] ?? 0);
$noArtist = isset($_POST['no_artist']) && (string)$_POST['no_artist'] === '1';
$errors = [];

if ($noArtist) {
    $artistIds = [];
}
$fanState = count($artistIds) === 0 ? 'none' : (count($artistIds) === 1 ? 'single' : 'multiple');
if ($giveArtistId > 0 && !in_array($giveArtistId, $artistIds, true)) {
    $errors[] = '今シーズンの応援先は、登録するアーティストから選んでください。';
}
if ($artistIds) {
    $placeholders = implode(',', array_fill(0, count($artistIds), '?'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM artists WHERE id IN ($placeholders)");
    $stmt->execute($artistIds);
    if ((int)$stmt->fetchColumn() !== count($artistIds)) {
        $errors[] = '選択されたアーティストを確認できませんでした。';
    }
}

if ($errors) {
    old_input($_POST);
    foreach ($errors as $error) {
        flash('error', $error);
    }
    redirect('fan_relation.php');
}

try {
    $pdo->beginTransaction();
    $userId = (int)$user['id'];
    $stmt = $pdo->prepare(
        'UPDATE users SET fan_state = ?, onboarding_completed = 1,
         give_artist_id = ?,
         give_season = ?,
         updated_at = NOW() WHERE id = ?'
    );
    $newGive = $giveArtistId ?: null;
    $stmt->execute([$fanState, $newGive, $newGive ? CURRENT_SEASON : null, $userId]);

    $insert = $pdo->prepare(
        "INSERT INTO user_artist_relations (user_id, artist_id, status, registered_at)
         VALUES (?, ?, 'active', NOW())
         ON DUPLICATE KEY UPDATE status = 'active', removal_effective_season = NULL"
    );
    foreach ($artistIds as $artistId) {
        $insert->execute([$userId, $artistId]);
    }

    if ($artistIds) {
        $placeholders = implode(',', array_fill(0, count($artistIds), '?'));
        $delete = $pdo->prepare(
            "DELETE FROM user_artist_relations
             WHERE user_id = ? AND artist_id NOT IN ($placeholders)"
        );
        $delete->execute(array_merge([$userId], $artistIds));
    } else {
        $delete = $pdo->prepare('DELETE FROM user_artist_relations WHERE user_id = ?');
        $delete->execute([$userId]);
    }
    $pdo->commit();
    $wasOnboarded = (bool)$user['onboarding_completed'];
    flash('success', $wasOnboarded ? '応援アーティストと今シーズンの応援先を更新しました。' : '設定を保存しました。おすすめを受け取ってみましょう。');
    redirect($wasOnboarded ? 'mypage.php' : 'index.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->__toString());
    old_input($_POST);
    flash('error', '設定を保存できませんでした。時間をおいてもう一度お試しください。');
    redirect('fan_relation.php');
}
