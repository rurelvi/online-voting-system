<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$body = get_json_body();
$emailOrUsername = trim($body['identifier'] ?? '');
$password = (string)($body['password'] ?? '');

if (!$emailOrUsername || !$password) {
  json_response(['error' => 'Missing credentials'], 400);
}

// Find by email or username
$stmt = $pdo->prepare('SELECT id, email, username, password_hash FROM users WHERE email = ? OR username = ? LIMIT 1');
$stmt->execute([$emailOrUsername, $emailOrUsername]);
$user = $stmt->fetch();
if (!$user || !verify_password($password, $user['password_hash'])) {
  json_response(['error' => 'Invalid credentials'], 401);
}

// Create session token (24h)
$token = random_token(48);
$expires = (new DateTime('+24 hours'))->format('Y-m-d H:i:s');
$stmt = $pdo->prepare('INSERT INTO sessions (user_id, token, expires_at) VALUES (?, ?, ?)');
$stmt->execute([$user['id'], $token, $expires]);

json_response([
  'access_token' => $token,
  'token_type' => 'Bearer',
  'expires_at' => $expires,
  'user' => [
    'id' => (int)$user['id'],
    'email' => $user['email'],
    'username' => $user['username'],
  ]
], 200);
