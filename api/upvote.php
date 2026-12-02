<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST')                       json_out(['error' => 'POST only'], 405);
$u = user();
if (!$u)                                                         json_out(['error' => 'Login required'], 401);
if (!csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null))             json_out(['error' => 'Invalid token'], 403);

$issueId = filter_var($_POST['issue_id'] ?? null, FILTER_VALIDATE_INT);
if (!$issueId)                                                   json_out(['error' => 'Invalid issue'], 422);

$pdo = db();
$chk = $pdo->prepare('SELECT 1 FROM issues WHERE id = ?');
$chk->execute([$issueId]);
if (!$chk->fetchColumn())                                        json_out(['error' => 'Issue not found'], 404);

try {
    $pdo->beginTransaction();

    // UNIQUE(user_id, issue_id) guarantees one upvote per user per issue.
    // First click inserts, clicking again removes it (toggle).
    $ins = $pdo->prepare('INSERT IGNORE INTO upvotes (user_id, issue_id) VALUES (?, ?)');
    $ins->execute([$u['id'], $issueId]);
    if ($ins->rowCount() === 1) {
        $voted = true;
    } else {
        $pdo->prepare('DELETE FROM upvotes WHERE user_id = ? AND issue_id = ?')->execute([$u['id'], $issueId]);
        $voted = false;
    }

    $pdo->prepare('UPDATE issues SET upvote_count = (SELECT COUNT(*) FROM upvotes WHERE issue_id = ?) WHERE id = ?')
        ->execute([$issueId, $issueId]);

    $cnt = $pdo->prepare('SELECT upvote_count FROM issues WHERE id = ?');
    $cnt->execute([$issueId]);
    $count = (int)$cnt->fetchColumn();

    $pdo->commit();
    json_out(['success' => true, 'voted' => $voted, 'count' => $count]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['success' => false, 'error' => 'Server error'], 500);
}
