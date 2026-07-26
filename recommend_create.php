<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php#give');
}
verify_csrf_token();

$type = (string)($_POST['recommendation_type'] ?? '');
$comment = trim((string)($_POST['comment'] ?? ''));
$categoryIds = category_ids_from_post($pdo);
$errors = [];
$videoId = 0;
$sourceDeliveryId = null;

if (!in_array($type, ['SEED', 'ECHO'], true)) {
    $errors[] = '紹介方法を確認できませんでした。';
}
if (text_length($comment) > 200) {
    $errors[] = 'ひとことは200文字以内で入力してください。';
}
try {
    $pdo->beginTransaction();

    if ($type === 'SEED') {
        $youtubeInput = trim((string)($_POST['youtube_url'] ?? ''));
        $youtubeId = extract_youtube_id($youtubeInput);
        $title = trim((string)($_POST['title'] ?? ''));
        $artistName = trim((string)($_POST['artist_name'] ?? ''));
        if (!$youtubeId) {
            $errors[] = 'YouTubeの通常URL、短縮URL、またはShorts URLを入力してください。';
        }
        if (text_length($title) < 1 || text_length($title) > 100) {
            $errors[] = '動画タイトルは1〜100文字で入力してください。';
        }
        if (text_length($artistName) < 1 || text_length($artistName) > 100) {
            $errors[] = 'アーティスト／チャンネルは1〜100文字で入力してください。';
        }
        if (($_POST['official_confirmed'] ?? '') !== '1') {
            $errors[] = '公式または権利者公開動画であることを確認してください。';
        }
        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id FROM artists WHERE name = ? LIMIT 1');
            $stmt->execute([$artistName]);
            $artistId = (int)($stmt->fetchColumn() ?: 0);
            if (!$artistId) {
                $stmt = $pdo->prepare('INSERT INTO artists (name, created_at) VALUES (?, NOW())');
                $stmt->execute([$artistName]);
                $artistId = (int)$pdo->lastInsertId();
            }
            if (is_excluded_artist($pdo, (int)$user['id'], $artistId)) {
            $errors[] = 'プロフィールで登録したアーティストの動画は紹介できません。';
            } else {
                $stmt = $pdo->prepare('SELECT id FROM videos WHERE youtube_video_id = ? LIMIT 1');
                $stmt->execute([$youtubeId]);
                $videoId = (int)($stmt->fetchColumn() ?: 0);
                if (!$videoId) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO videos
                         (artist_id, youtube_video_id, youtube_url, title, thumbnail_url, status, created_at)
                         VALUES (?, ?, ?, ?, ?, "active", NOW())'
                    );
                    $stmt->execute([$artistId, $youtubeId, youtube_url($youtubeId), $title, youtube_thumbnail_url($youtubeId)]);
                    $videoId = (int)$pdo->lastInsertId();
                } else {
                    $stmt = $pdo->prepare('SELECT artist_id FROM videos WHERE id = ?');
                    $stmt->execute([$videoId]);
                    if (is_excluded_artist($pdo, (int)$user['id'], (int)$stmt->fetchColumn())) {
                        $errors[] = 'この動画のアーティストはプロフィールに登録されているため、紹介できません。';
                    }
                }
            }
        }
    }

    if ($type === 'ECHO') {
        $sourceDeliveryId = (int)($_POST['delivery_id'] ?? 0);
        if (!$sourceDeliveryId || !can_echo_delivery($pdo, (int)$user['id'], $sourceDeliveryId)) {
            $errors[] = '紹介できるのは、あなたが「よかった」と保存した未紹介の動画だけです。';
        } else {
            $stmt = $pdo->prepare(
                'SELECT source.video_id
                 FROM inbox_deliveries d
                 JOIN recommendations source ON source.id = d.recommendation_id
                 WHERE d.id = ? AND d.user_id = ?'
            );
            $stmt->execute([$sourceDeliveryId, $user['id']]);
            $videoId = (int)$stmt->fetchColumn();
        }
    }

    if ($errors) {
        $pdo->rollBack();
        foreach ($errors as $error) {
            flash('error', $error);
        }
        redirect('index.php' . ($sourceDeliveryId ? '?delivery_id=' . $sourceDeliveryId . '#echo' : '#give'));
    }

    $stmt = $pdo->prepare(
        'INSERT INTO recommendations
         (user_id, video_id, recommendation_type, source_delivery_id, comment, status, sent_date, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, "active", CURDATE(), NOW(), NOW())'
    );
    $stmt->execute([$user['id'], $videoId, $type, $sourceDeliveryId, $comment ?: null]);
    $recommendationId = (int)$pdo->lastInsertId();
    save_recommendation_categories($pdo, $recommendationId, $categoryIds);
    $pdo->commit();

    flash('success', '動画を紹介しました。');
    redirect('index.php#give');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->__toString());
    if ((int)($e->errorInfo[1] ?? 0) === 1062 && $type === 'ECHO') {
        flash('error', 'この動画はすでに紹介済みです。');
    } else {
        flash('error', '動画を紹介できませんでした。入力内容を確認して、もう一度お試しください。');
    }
    redirect('index.php#give');
}
