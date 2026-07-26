<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('discover.php');
}
verify_csrf_token();
$user = require_user($pdo);
$userId = (int)$user['id'];
$videoId = (int)($_POST['video_id'] ?? 0);
$decision = (string)($_POST['decision'] ?? '');

if ($videoId < 1 || !in_array($decision, ['recommend', 'skip'], true)) {
    flash('error', '操作内容を確認できませんでした。');
    redirect('discover.php');
}
$stmt = $pdo->prepare(
    "SELECT v.id, v.artist_id, v.title FROM videos v
     WHERE v.id = ? AND v.status = 'active' LIMIT 1"
);
$stmt->execute([$videoId]);
$video = $stmt->fetch();
if (!$video) {
    flash('error', '動画を確認できませんでした。');
    redirect('discover.php');
}
if ($decision === 'recommend' && is_excluded_artist($pdo, $userId, (int)$video['artist_id'])) {
    flash('error', '応援登録中のアーティストは他薦できません。');
    redirect('discover.php#video-' . $videoId);
}

try {
    $pdo->beginTransaction();
    $recommendationId = null;
    if ($decision === 'recommend') {
        $stmt = $pdo->prepare(
            "SELECT id FROM recommendations
             WHERE user_id = ? AND video_id = ? AND status = 'active' LIMIT 1"
        );
        $stmt->execute([$userId, $videoId]);
        $recommendationId = $stmt->fetchColumn();
        if (!$recommendationId) {
            $stmt = $pdo->prepare(
                "INSERT INTO recommendations
                 (user_id, video_id, recommendation_type, comment, status, sent_date, created_at, updated_at)
                 VALUES (?, ?, 'SEED', NULL, 'active', CURDATE(), NOW(), NOW())"
            );
            $stmt->execute([$userId, $videoId]);
            $recommendationId = (int)$pdo->lastInsertId();
        }
    }
    $stmt = $pdo->prepare(
        "INSERT INTO discovery_decisions (user_id, video_id, decision, recommendation_id, created_at, updated_at)
         VALUES (?, ?, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE decision = VALUES(decision),
         recommendation_id = VALUES(recommendation_id), updated_at = NOW()"
    );
    $stmt->execute([$userId, $videoId, $decision === 'recommend' ? 'recommended' : 'skipped', $recommendationId ?: null]);
    $pdo->commit();
    flash('success', $decision === 'recommend' ? 'この作品を推薦しました。' : '今回は推薦しない作品として保存しました。');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->__toString());
    flash('error', '操作を保存できませんでした。');
}
redirect('discover.php#video-' . $videoId);
