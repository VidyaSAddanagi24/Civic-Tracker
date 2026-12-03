<?php
require_once __DIR__ . '/../config/db.php';

if (!user()) json_out(['error' => 'Login required'], 401);

header('Cache-Control: no-store');

$row = db()->query(
    "SELECT COUNT(*)                                   AS total,
            COALESCE(SUM(status = 'Pending'), 0)       AS pending,
            COALESCE(SUM(status = 'In Progress'), 0)   AS progress,
            COALESCE(SUM(status = 'Resolved'), 0)      AS resolved,
            COALESCE(SUM(upvote_count), 0)             AS upvotes
     FROM issues"
)->fetch();

$row = array_map('intval', $row);
$row['rate'] = $row['total'] > 0 ? (int)round($row['resolved'] / $row['total'] * 100) : 0;

json_out($row);