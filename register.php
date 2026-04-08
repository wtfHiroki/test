<?php
// ─────────────────────────────────────────────────────────────────────────────
//  register.php  –  POST /api/register
//  Body (JSON): { "username": "...", "email": "...", "password": "..." }
//  Returns: { "success": true, "token": "...", "user": { id, username, email } }
// ─────────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$body = json_decode(file_get_contents('php://input'), true);
$username = trim($body['username'] ?? '');
$email    = trim($body['email']    ?? '');
$password = $body['password']      ?? '';

// ── Validation ────────────────────────────────────────────────────────────────
if (strlen($username) < 3)         jsonError('Username must be at least 3 characters.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Invalid email address.');
if (strlen($password) < 6)         jsonError('Password must be at least 6 characters.');

$db = getDb();

// ── Check uniqueness ──────────────────────────────────────────────────────────
$stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->execute([$username, $email]);
if ($stmt->fetch()) jsonError('Username or email already taken.');

// ── Insert ────────────────────────────────────────────────────────────────────
$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $db->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
$stmt->execute([$username, $email, $hash]);
$userId = (int) $db->lastInsertId();

// ── Issue token (expires in 30 days) ─────────────────────────────────────────
$token = jwtEncode([
    'sub' => $userId,
    'exp' => time() + 60 * 60 * 24 * 30,
]);

jsonSuccess([
    'token' => $token,
    'user'  => ['id' => $userId, 'username' => $username, 'email' => $email],
], 201);