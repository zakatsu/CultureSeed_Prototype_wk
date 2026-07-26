<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

try {
    $pdo = db_conn();
} catch (Throwable $e) {
    error_log($e->__toString());
    http_response_code(503);
    exit(
        '<!doctype html><html lang="ja"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' .
        '<title>CULTURE SEED | セットアップ</title><body style="margin:0;background:#fafafa;color:#222;font-family:system-ui,sans-serif">' .
        '<main style="max-width:680px;margin:12vh auto;padding:32px;border:1px solid #ddd;border-radius:12px;background:#fff">' .
        '<p style="font-size:12px;color:#777">CULTURE SEED</p><h1>データベースへ接続できません</h1>' .
        '<p>MySQLを起動し、READMEの手順に沿って <code>sql/schema.sql</code> と <code>sql/seed.sql</code> を読み込んでください。</p>' .
        '</main></body></html>'
    );
}
