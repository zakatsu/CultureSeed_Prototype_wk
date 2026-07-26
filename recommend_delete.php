<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$user = require_user($pdo);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('my_seeds.php');
}
verify_csrf_token();
$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare("UPDATE recommendations SET status = 'deleted', updated_at = NOW() WHERE id = ? AND user_id = ? AND status = 'active'");
$stmt->execute([$id, $user['id']]);
if ($stmt->rowCount()) {
    flash('success', '紹介履歴から削除しました。');
} else {
    flash('error', '削除できる紹介履歴が見つかりませんでした。');
}
redirect('my_seeds.php');
