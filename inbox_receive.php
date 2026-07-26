<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_user($pdo);
redirect('index.php?new=1');
