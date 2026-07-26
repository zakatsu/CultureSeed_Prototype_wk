<?php
declare(strict_types=1);

const SEED_REACH_MIN_RESPONSES = 3;
const CURRENT_SEASON = '2026-Q3';

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('画面の有効期限が切れました。前の画面へ戻り、もう一度お試しください。');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function consume_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($flashes) ? $flashes : [];
}

function old_input(array $values): void
{
    $_SESSION['old_input'] = $values;
}

function consume_old_input(): array
{
    $values = $_SESSION['old_input'] ?? [];
    unset($_SESSION['old_input']);
    return is_array($values) ? $values : [];
}

function extract_youtube_id(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['host'])) {
        return null;
    }
    $host = strtolower(preg_replace('/^www\./', '', $parts['host']));
    $id = null;

    if ($host === 'youtu.be') {
        $id = trim($parts['path'] ?? '', '/');
        $id = explode('/', $id)[0] ?? null;
    } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
        $path = trim($parts['path'] ?? '', '/');
        if ($path === 'watch') {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? null;
        } elseif (str_starts_with($path, 'shorts/') || str_starts_with($path, 'embed/')) {
            $segments = explode('/', $path);
            $id = $segments[1] ?? null;
        }
    }

    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
}

function youtube_url(string $videoId): string
{
    return 'https://www.youtube.com/watch?v=' . rawurlencode($videoId);
}

function youtube_embed_url(string $videoId): string
{
    return 'https://www.youtube-nocookie.com/embed/' . rawurlencode($videoId);
}

function youtube_thumbnail_url(string $videoId): string
{
    return 'https://img.youtube.com/vi/' . rawurlencode($videoId) . '/hqdefault.jpg';
}

function recommendation_type_label(string $type): string
{
    return $type === 'ECHO' ? '受け取った動画を再紹介' : '自分で登録';
}

function get_categories(PDO $pdo): array
{
    return $pdo->query('SELECT id, code, name FROM categories ORDER BY sort_order')->fetchAll();
}

function get_excluded_artist_ids(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT artist_id FROM user_artist_relations
         WHERE user_id = ? AND status = 'active'
         UNION
         SELECT give_artist_id FROM users WHERE id = ? AND give_artist_id IS NOT NULL"
    );
    $stmt->execute([$userId, $userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function is_excluded_artist(PDO $pdo, int $userId, int $artistId): bool
{
    return in_array($artistId, get_excluded_artist_ids($pdo, $userId), true);
}

function get_unreacted_delivery(PDO $pdo, int $userId, ?int $recommendationId = null): ?array
{
    $sql = "SELECT d.id AS delivery_id, d.delivery_reason, d.source_period, r.id AS recommendation_id,
                   r.comment, r.recommendation_type, v.id AS video_id, v.youtube_video_id,
                   v.title, a.name AS artist_name,
                   GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR '・') AS categories
            FROM inbox_deliveries d
            JOIN recommendations r ON r.id = d.recommendation_id AND r.status = 'active'
            JOIN videos v ON v.id = r.video_id AND v.status = 'active'
            JOIN artists a ON a.id = v.artist_id
            LEFT JOIN recommendation_categories rc ON rc.recommendation_id = r.id
            LEFT JOIN categories c ON c.id = rc.category_id
            LEFT JOIN inbox_reactions ir ON ir.delivery_id = d.id
            WHERE d.user_id = ? AND ir.id IS NULL";
    $params = [$userId];
    if ($recommendationId !== null) {
        $sql .= ' AND d.recommendation_id = ?';
        $params[] = $recommendationId;
    }
    $sql .= ' GROUP BY d.id ORDER BY d.delivered_at DESC LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: null;
}

function get_next_inbox_candidate(PDO $pdo, int $userId, ?int $preferredRecommendationId = null): ?array
{
    $excluded = get_excluded_artist_ids($pdo, $userId);
    $periods = [
        ['hours' => 24, 'label' => '24h'],
        ['hours' => 168, 'label' => '7d'],
    ];

    foreach ($periods as $period) {
        $params = [$userId, $userId];
        $artistSql = '';
        if ($excluded) {
            $placeholders = implode(',', array_fill(0, count($excluded), '?'));
            $artistSql = " AND v.artist_id NOT IN ($placeholders)";
            $params = array_merge($params, $excluded);
        }
        $preferredSql = '';
        if ($preferredRecommendationId !== null) {
            $preferredSql = ' AND r.id = ?';
            $params[] = $preferredRecommendationId;
        }
        $sql = "SELECT r.id AS recommendation_id, r.comment, r.recommendation_type,
                       v.id AS video_id, v.youtube_video_id, v.title, v.artist_id,
                       a.name AS artist_name,
                       GROUP_CONCAT(DISTINCT c.name ORDER BY c.sort_order SEPARATOR '・') AS categories
                FROM recommendations r
                JOIN videos v ON v.id = r.video_id AND v.status = 'active'
                JOIN artists a ON a.id = v.artist_id
                LEFT JOIN recommendation_categories rc ON rc.recommendation_id = r.id
                LEFT JOIN categories c ON c.id = rc.category_id
                WHERE r.status = 'active'
                  AND r.user_id <> ?
                  AND NOT EXISTS (
                      SELECT 1 FROM inbox_deliveries seen
                      JOIN recommendations seen_r ON seen_r.id = seen.recommendation_id
                      WHERE seen.user_id = ? AND seen_r.video_id = r.video_id
                  )
                  $artistSql $preferredSql
                  AND r.created_at >= DATE_SUB(NOW(), INTERVAL {$period['hours']} HOUR)
                GROUP BY r.id
                ORDER BY RAND()
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $candidate = $stmt->fetch();
        if ($candidate) {
            $candidate['source_period'] = $period['label'];
            return $candidate;
        }
        if ($preferredRecommendationId !== null) {
            break;
        }
    }
    return null;
}

function deliver_candidate(PDO $pdo, int $userId, array $candidate): ?array
{
    $reason = $candidate['categories']
        ? $candidate['categories'] . 'がポイントの動画'
        : 'おすすめ動画';
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO inbox_deliveries
             (user_id, recommendation_id, source_period, delivery_reason, delivered_at)
             VALUES (?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$userId, $candidate['recommendation_id'], $candidate['source_period'], $reason]);
    } catch (PDOException $e) {
        if ((int)($e->errorInfo[1] ?? 0) !== 1062) {
            throw $e;
        }
    }
    return get_unreacted_delivery($pdo, $userId, (int)$candidate['recommendation_id']);
}

function can_echo_delivery(PDO $pdo, int $userId, int $deliveryId): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1
         FROM inbox_deliveries d
         JOIN inbox_reactions ir ON ir.delivery_id = d.id AND ir.reaction_type = 'reached'
         LEFT JOIN recommendations echo ON echo.source_delivery_id = d.id
         WHERE d.id = ? AND d.user_id = ? AND echo.id IS NULL
         LIMIT 1"
    );
    $stmt->execute([$deliveryId, $userId]);
    return (bool)$stmt->fetchColumn();
}

function category_ids_from_post(PDO $pdo): array
{
    $raw = $_POST['categories'] ?? [];
    if (!is_array($raw)) {
        return [];
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn($id) => $id > 0)));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function save_recommendation_categories(PDO $pdo, int $recommendationId, array $categoryIds): void
{
    $stmt = $pdo->prepare('INSERT INTO recommendation_categories (recommendation_id, category_id) VALUES (?, ?)');
    foreach ($categoryIds as $categoryId) {
        $stmt->execute([$recommendationId, $categoryId]);
    }
}

function render_category_checkboxes(array $categories, array $selected = []): void
{
    foreach ($categories as $category) {
        $id = (int)$category['id'];
        $checked = in_array($id, $selected, true) ? ' checked' : '';
        echo '<label class="chip-check"><input type="checkbox" name="categories[]" value="' . $id . '"' . $checked . '><span>' . h($category['name']) . '</span></label>';
    }
}

function get_cross_fandom_playlist(PDO $pdo, int $userId, int $limit = 8): array
{
    $stmt = $pdo->prepare(
        "SELECT artist_id FROM user_artist_relations
         WHERE user_id = ? AND status = 'active'"
    );
    $stmt->execute([$userId]);
    $myArtistIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $buckets = ['favorite' => [], 'supporters' => [], 'mine' => [], 'fallback' => []];
    if ($myArtistIds) {
        $artistPlaceholders = implode(',', array_fill(0, count($myArtistIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT DISTINCT v.id, v.youtube_video_id, v.title, a.name AS artist_name,
                    '推しファンダムの楽曲' AS source_label
             FROM videos v
             JOIN artists a ON a.id = v.artist_id
             WHERE v.artist_id IN ($artistPlaceholders) AND v.status = 'active'
             ORDER BY v.created_at DESC
             LIMIT 8"
        );
        $stmt->execute($myArtistIds);
        $buckets['favorite'] = $stmt->fetchAll();

        $supporterParams = array_merge($myArtistIds, [$userId], $myArtistIds);
        $stmt = $pdo->prepare(
            "SELECT DISTINCT v.id, v.youtube_video_id, v.title, a.name AS artist_name,
                    '推しを紹介した人のおすすめ' AS source_label,
                    MAX(other_r.created_at) AS recommended_at
             FROM recommendations supported_r
             JOIN videos supported_v ON supported_v.id = supported_r.video_id
             JOIN recommendations other_r ON other_r.user_id = supported_r.user_id
                                          AND other_r.status = 'active'
             JOIN videos v ON v.id = other_r.video_id AND v.status = 'active'
             JOIN artists a ON a.id = v.artist_id
             WHERE supported_r.status = 'active'
               AND supported_v.artist_id IN ($artistPlaceholders)
               AND supported_r.user_id <> ?
               AND v.artist_id NOT IN ($artistPlaceholders)
             GROUP BY v.id
             ORDER BY MAX(other_r.created_at) DESC
             LIMIT 12"
        );
        $stmt->execute($supporterParams);
        $buckets['supporters'] = $stmt->fetchAll();
    }

    $stmt = $pdo->prepare(
        "SELECT DISTINCT v.id, v.youtube_video_id, v.title, a.name AS artist_name,
                '自分が紹介した楽曲' AS source_label, r.created_at AS recommended_at
         FROM recommendations r
         JOIN videos v ON v.id = r.video_id AND v.status = 'active'
         JOIN artists a ON a.id = v.artist_id
         WHERE r.user_id = ? AND r.status = 'active'
         ORDER BY r.created_at DESC
         LIMIT 12"
    );
    $stmt->execute([$userId]);
    $buckets['mine'] = $stmt->fetchAll();

    $buckets['fallback'] = $pdo->query(
        "SELECT v.id, v.youtube_video_id, v.title, a.name AS artist_name,
                'みんなのおすすめ' AS source_label,
                SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END) AS score
         FROM recommendations r
         JOIN videos v ON v.id = r.video_id AND v.status = 'active'
         JOIN artists a ON a.id = v.artist_id
         WHERE r.status = 'active'
         GROUP BY v.id
         ORDER BY SUM(CASE WHEN r.recommendation_type = 'SEED' THEN 1.0 ELSE 0.5 END) DESC,
                  MAX(r.created_at) DESC
         LIMIT 16"
    )->fetchAll();

    $playlist = [];
    $seenVideoIds = [];
    $bucketOrder = ['favorite', 'supporters', 'mine'];
    while (count($playlist) < $limit) {
        $added = false;
        foreach ($bucketOrder as $bucketName) {
            while ($buckets[$bucketName]) {
                $video = array_shift($buckets[$bucketName]);
                $videoId = (int)$video['id'];
                if (isset($seenVideoIds[$videoId])) {
                    continue;
                }
                $playlist[] = $video;
                $seenVideoIds[$videoId] = true;
                $added = true;
                break;
            }
            if (count($playlist) >= $limit) {
                break;
            }
        }
        if (!$added) {
            break;
        }
    }
    foreach ($buckets['fallback'] as $video) {
        $videoId = (int)$video['id'];
        if (isset($seenVideoIds[$videoId])) {
            continue;
        }
        $playlist[] = $video;
        $seenVideoIds[$videoId] = true;
        if (count($playlist) >= $limit) {
            break;
        }
    }

    return $playlist;
}
