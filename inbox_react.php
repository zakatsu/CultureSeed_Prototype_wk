<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf_token();

$deliveryId = (int)($_POST['delivery_id'] ?? 0);
$reactionType = (string)($_POST['reaction_type'] ?? '');
$comment = trim((string)($_POST['comment'] ?? ''));
$nextAction = (string)($_POST['next_action'] ?? 'save');

if (!in_array($reactionType, ['reached', 'unsure', 'not_for_me', 'skipped'], true)) {
    flash('error', '今の反応を1つ選んでください。');
    redirect('index.php');
}
if (text_length($comment) > 200) {
    flash('error', 'コメントは200文字以内で入力してください。');
    redirect('index.php');
}
$stmt = $pdo->prepare('SELECT 1 FROM inbox_deliveries WHERE id = ? AND user_id = ?');
$stmt->execute([$deliveryId, $user['id']]);
if (!$stmt->fetchColumn()) {
    http_response_code(403);
    exit('この受け取りには反応できません。');
}

$stmt = $pdo->prepare(
    'INSERT INTO inbox_reactions (delivery_id, reaction_type, comment, created_at, updated_at)
     VALUES (?, ?, ?, NOW(), NOW())
     ON DUPLICATE KEY UPDATE reaction_type = VALUES(reaction_type), comment = VALUES(comment), updated_at = NOW()'
);
$stmt->execute([$deliveryId, $reactionType, $comment ?: null]);

if ($reactionType === 'skipped') {
    flash('info', '今回は見送った動画として保存しました。');
    redirect('index.php?new=1');
}

flash('success', '感想を保存しました。');

if ($nextAction === 'echo') {
    if ($reactionType === 'reached') {
        redirect('index.php?delivery_id=' . $deliveryId . '#echo');
    }
        flash('info', '紹介できるのは「よかった」と保存した動画だけです。今回の感想は保存しました。');
}
redirect('index.php?new=1');
