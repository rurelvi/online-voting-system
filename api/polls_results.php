<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth($pdo);
$pollId = (int)($_GET['id'] ?? 0);
if ($pollId <= 0) json_response(['error' => 'poll id required'], 400);

// Aggregate results per option
$stmt = $pdo->prepare('SELECT o.id as option_id, o.text, o.order_index, COUNT(v.id) as votes
FROM options o
LEFT JOIN votes v ON v.option_id = o.id AND v.poll_id = o.poll_id
WHERE o.poll_id = ?
GROUP BY o.id, o.text, o.order_index
ORDER BY o.order_index ASC');
$stmt->execute([$pollId]);
$rows = $stmt->fetchAll();

json_response(['poll_id' => $pollId, 'results' => $rows], 200);
