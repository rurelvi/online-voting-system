<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/middleware.php';
require_once __DIR__ . '/helpers.php';

$user = require_auth($pdo);
$pollId = (int)($_GET['id'] ?? 0);
$body = get_json_body();
$optionId = (int)($body['option_id'] ?? 0);

if ($pollId <= 0 || $optionId <= 0) {
  json_response(['error' => 'poll id and option_id required'], 400);
}

// Ensure option belongs to poll and poll is active
$stmt = $pdo->prepare('SELECT p.is_active FROM options o JOIN polls p ON p.id = o.poll_id WHERE o.id = ? AND p.id = ?');
$stmt->execute([$optionId, $pollId]);
$row = $stmt->fetch();
if (!$row) json_response(['error' => 'Invalid option for poll'], 400);
if ((int)$row['is_active'] !== 1) json_response(['error' => 'Poll is not active'], 400);

try {
  $stmt = $pdo->prepare('INSERT INTO votes (poll_id, option_id, user_id) VALUES (?, ?, ?)');
  $stmt->execute([$pollId, $optionId, $user['user_id']]);
  json_response(['status' => 'voted'], 201);
} catch (PDOException $e) {
  if ($e->getCode() === '23000') {
    json_response(['error' => 'You have already voted for this poll'], 409);
  }
  json_response(['error' => 'Server error'], 500);
}
