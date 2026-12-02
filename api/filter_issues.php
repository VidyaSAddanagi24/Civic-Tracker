<?php
require_once __DIR__ . '/../config/db.php';

$u = user();
if (!$u) json_out(['error' => 'Login required'], 401);

$cat = $_GET['category'] ?? '';
$st  = $_GET['status'] ?? '';

$sql = 'SELECT i.*, u.name AS author, (v.id IS NOT NULL) AS voted
        FROM issues i
        JOIN users u ON u.id = i.user_id
        LEFT JOIN upvotes v ON v.issue_id = i.id AND v.user_id = :uid
        WHERE 1 = 1';
$params = [':uid' => $u['id']];

// whitelist filters; anything unknown is ignored
if (in_array($cat, CATEGORIES, true)) { $sql .= ' AND i.category = :cat'; $params[':cat'] = $cat; }
if (in_array($st,  STATUSES,   true)) { $sql .= ' AND i.status = :st';    $params[':st']  = $st;  }
$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $like = '%' . addcslashes(mb_substr($q, 0, 60), '%_\\') . '%';
    $sql .= ' AND (i.title LIKE :q1 OR i.description LIKE :q2)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
$sql .= (($_GET['sort'] ?? '') === 'top')
    ? ' ORDER BY i.upvote_count DESC, i.created_at DESC'
    : ' ORDER BY i.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$markers = array_map(fn($r) => [
    'id'       => (int)$r['id'],
    'title'    => $r['title'],        // escaped client-side via textContent
    'category' => $r['category'],
    'status'   => $r['status'],
    'lat'      => (float)$r['latitude'],
    'lng'      => (float)$r['longitude'],
], $rows);

json_out([
    'count'   => count($rows),
    'html'    => implode('', array_map('render_issue_card', $rows)),
    'markers' => $markers,
]);
