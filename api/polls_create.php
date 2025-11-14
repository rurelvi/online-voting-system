<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth($pdo);
$body = get_json_body();
$title = trim($body['title'] ?? '');
$description = trim($body['description'] ?? '');
$options = $body['options'] ?? [];

if ($title === '' || !is_array($options) || count(array_filter($options)) < 2) {
  json_response(['error' => 'Title and at least two options are required'], 400);
}

try {
  $pdo->beginTransaction();
  $stmt = $pdo->prepare('INSERT INTO polls (title, description, is_active, created_by) VALUES (?, ?, 1, ?)');
  $stmt->execute([$title, $description, $user['user_id']]);
  $pollId = (int)$pdo->lastInsertId();

  $optStmt = $pdo->prepare('INSERT INTO options (poll_id, text, order_index) VALUES (?, ?, ?)');
  $i = 0;
  foreach ($options as $optText) {
    $t = trim((string)$optText);
    if ($t === '') continue;
    $optStmt->execute([$pollId, $t, $i++]);
  }
  if ($i < 2) {
    $pdo->rollBack();
    json_response(['error' => 'At least two non-empty options are required'], 400);
  }
  $pdo->commit();

  json_response(['id' => $pollId, 'title' => $title], 201);
} catch (PDOException $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  if ($e->getCode() === '23000') {
    json_response(['error' => 'Duplicate option text in the same poll'], 409);
  }
  json_response(['error' => 'Server error'], 500);
}
