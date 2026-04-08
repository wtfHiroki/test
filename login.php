<?php
// ─────────────────────────────────────────────────────────────────────────────
//  login.php  –  POST /api/login
//  Body (JSON): { "email": "...", "password": "..." }
//  Returns: { "success": true, "token": "...", "user": { id, username, email } }
// ─────────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$body     = json_decode(file_get_contents('php://input'), true);
$email    = trim($body['email']    ?? '');
$password = $body['password']      ?? '';

if (!$email || !$password) jsonError('Email and password are required.');

$db   = getDb();
$stmt = $db->prepare('SELECT id, username, email, password FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    jsonError('Invalid email or password.', 401);
}

// ── Issue token ───────────────────────────────────────────────────────────────
$token = jwtEncode([
    'sub' => $user['id'],
    'exp' => time() + 60 * 60 * 24 * 30,
]);

jsonSuccess([
    'token' => $token,
    'user'  => [
        'id'       => $user['id'],
        'username' => $user['username'],
        'email'    => $user['email'],
    ],
]);