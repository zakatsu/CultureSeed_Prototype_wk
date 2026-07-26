<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my_seeds.php');
}
verify_csrf_token();
$id = (int)($_POST['id'] ?? 0);
$comment = trim((string)($_POST['comment'] ?? ''));
$categoryIds = category_ids_from_post($pdo);
if (text_length($comment) > 200) {
    flash('error', 'コメントは200文字以内で入力してください。');
    redirect('recommend_edit.php?id=' . $id);
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE recommendations SET comment = ?, updated_at = NOW() WHERE id = ? AND user_id = ? AND status = 'active'");
    $stmt->execute([$comment ?: null, $id, $user['id']]);
    if ($stmt->rowCount() === 0) {
        throw new RuntimeException('owned recommendation not found');
    }
    $stmt = $pdo->prepare('DELETE FROM recommendation_categories WHERE recommendation_id = ?');
    $stmt->execute([$id]);
    save_recommendation_categories($pdo, $id, $categoryIds);
    $pdo->commit();
    flash('success', 'カテゴリとコメントを更新しました。');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->__toString());
    flash('error', '更新できませんでした。');
}
redirect('my_seeds.php');

