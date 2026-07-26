<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_user($pdo);

$query = isset($_GET['delivery_id']) ? '?delivery_id=' . (int)$_GET['delivery_id'] . '#echo' : '#give';
redirect('index.php' . $query);
