<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$body = get_json_body();
$email = trim($body['email'] ?? '');
$username = trim($body['username'] ?? '');
$password = (string)($body['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  json_response(['error' => 'Invalid email'], 400);
}
if (!$username || strlen($username) < 3) {
  json_response(['error' => 'Username must be at least 3 chars'], 400);
}
if (strlen($password) < 6) {
  json_response(['error' => 'Password must be at least 6 chars'], 400);
}

try {
  $stmt = $pdo->prepare('INSERT INTO users (email, username, password_hash) VALUES (?, ?, ?)');
  $stmt->execute([$email, $username, hash_password($password)]);
  $id = (int)$pdo->lastInsertId();
  json_response(['id' => $id, 'email' => $email, 'username' => $username], 201);
} catch (PDOException $e) {
  if ($e->getCode() === '23000') {
    json_response(['error' => 'Email or username already exists'], 409);
  }
  json_response(['error' => 'Server error'], 500);
}
