<?php
function json_response($data, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json');
  header('Cache-Control: no-store');
  echo json_encode($data);
  exit;
}

function get_json_body() {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

function hash_password($password) {
  return password_hash($password, PASSWORD_BCRYPT);
}

function verify_password($password, $hash) {
  return password_verify($password, $hash);
}

function random_token($length = 64) {
  return rtrim(strtr(base64_encode(random_bytes($length)), '+/', '-_'), '=');
}
