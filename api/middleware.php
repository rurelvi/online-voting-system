<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function get_authorized_user(PDO $pdo) {
  $headers = getallheaders();
  $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
  if (!preg_match('/Bearer\s+(.*)/i', $auth, $m)) {
    return null;
  }
  $token = trim($m[1]);
  $stmt = $pdo->prepare('SELECT s.user_id, u.email, u.username FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.token = ? AND s.expires_at > NOW()');
  $stmt->execute([$token]);
  $row = $stmt->fetch();
  if (!$row) return null;
  return $row; // [user_id, email, username]
}

function require_auth(PDO $pdo) {
  $u = get_authorized_user($pdo);
  if (!$u) json_response(['error' => 'Unauthorized'], 401);
  return $u;
}
