<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth($pdo);

$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = min(50, max(1, (int)($_GET['page_size'] ?? 20)));
$offset = ($page - 1) * $pageSize;

$total = (int)$pdo->query('SELECT COUNT(*) AS c FROM polls')->fetch()['c'];

// Fetch polls page
$stmt = $pdo->prepare('SELECT p.id, p.title, p.description, p.is_active, p.created_at
FROM polls p
ORDER BY p.created_at DESC
LIMIT :lim OFFSET :off');
$stmt->bindValue(':lim', $pageSize, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

// Fetch options for these polls and group in PHP (works on MariaDB/MySQL without JSON functions)
if ($rows) {
  $ids = array_column($rows, 'id');
  $in = implode(',', array_fill(0, count($ids), '?'));
  $optStmt = $pdo->prepare("SELECT id, poll_id, text, order_index FROM options WHERE poll_id IN ($in) ORDER BY order_index ASC");
  $optStmt->execute($ids);
  $opts = $optStmt->fetchAll();
  $byPoll = [];
  foreach ($opts as $o) {
    $byPoll[$o['poll_id']][] = [
      'id' => (int)$o['id'],
      'text' => $o['text'],
      'order_index' => (int)$o['order_index'],
    ];
  }
  foreach ($rows as &$r) {
    $r['options'] = $byPoll[$r['id']] ?? [];
  }
}

json_response([
  'page' => $page,
  'page_size' => $pageSize,
  'total' => $total,
  'results' => $rows
]);
