<?php
// ─────────────────────────────────────────────────────────────────────────────
//  watchlist.php  –  Unified watchlist endpoint (routes by method)
//
//  GET    /api/watchlist.php          → list all watchlist items for the user
//  POST   /api/watchlist.php          → add an anime to the watchlist
//           Body: { "anime_id": "...", "anime_name": "...", "image_url": "..." }
//  DELETE /api/watchlist.php          → remove an anime
//           Body: { "anime_id": "..." }
//  GET    /api/watchlist.php?check=1&anime_id=... → returns { "in_watchlist": bool }
// ─────────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/db.php';

$payload = requireAuth();                  // aborts with 401 if no valid token
$userId  = (int) $payload['sub'];
$db      = getDb();
$method  = $_SERVER['REQUEST_METHOD'];

// ── GET: list or check ────────────────────────────────────────────────────────
if ($method === 'GET') {
    if (isset($_GET['check']) && isset($_GET['anime_id'])) {
        $animeId = trim($_GET['anime_id']);
        $stmt = $db->prepare(
            'SELECT 1 FROM watchlist WHERE user_id = ? AND anime_id = ? LIMIT 1'
        );
        $stmt->execute([$userId, $animeId]);
        jsonSuccess(['in_watchlist' => (bool) $stmt->fetch()]);
    }

    $stmt = $db->prepare(
        'SELECT anime_id, anime_name, image_url, added_at
         FROM watchlist
         WHERE user_id = ?
         ORDER BY added_at DESC'
    );
    $stmt->execute([$userId]);
    jsonSuccess(['watchlist' => $stmt->fetchAll()]);
}

// ── POST: add ─────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $body      = json_decode(file_get_contents('php://input'), true);
    $animeId   = trim($body['anime_id']   ?? '');
    $animeName = trim($body['anime_name'] ?? '');
    $imageUrl  = trim($body['image_url']  ?? '');

    if (!$animeId || !$animeName) jsonError('anime_id and anime_name are required.');

    // INSERT IGNORE keeps the UNIQUE constraint happy if already added
    $stmt = $db->prepare(
        'INSERT IGNORE INTO watchlist (user_id, anime_id, anime_name, image_url)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $animeId, $animeName, $imageUrl ?: null]);
    jsonSuccess(['message' => 'Added to watchlist.'], 201);
}

// ── DELETE: remove ────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $body    = json_decode(file_get_contents('php://input'), true);
    $animeId = trim($body['anime_id'] ?? '');

    if (!$animeId) jsonError('anime_id is required.');

    $stmt = $db->prepare(
        'DELETE FROM watchlist WHERE user_id = ? AND anime_id = ?'
    );
    $stmt->execute([$userId, $animeId]);
    jsonSuccess(['message' => 'Removed from watchlist.']);
}

jsonError('Method not allowed', 405);