<?php
// Receives a Firebase ID token, asks Firebase to verify it, starts the PHP session.
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
header('Content-Type: application/json');

function fail(int $code, string $message): never {
    http_response_code($code);
    exit(json_encode(['error' => $message]));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'POST only.');
if (!csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) fail(403, 'Page expired. Reload and try again.');

$body = json_decode(file_get_contents('php://input'), true);
$token = is_array($body) ? ($body['idToken'] ?? null) : null;
if (!is_string($token) || $token === '') fail(400, 'Missing token.');

$ch = curl_init('https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . FIREBASE_API_KEY);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(['idToken' => $token]),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
]);
$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if ($response === false || $status >= 500) fail(502, 'Could not reach Firebase. Try again.');

$account = json_decode($response, true)['users'][0] ?? null;
if ($status !== 200 || !$account || !empty($account['disabled'])) fail(401, 'Sign-in not accepted.');

$email = strtolower($account['email'] ?? '');
if (empty($account['emailVerified']) || !str_ends_with($email, '@gmail.com')) {
    fail(403, 'A verified Gmail address is required.');
}

try {
    $name = mb_substr($account['displayName'] ?? strstr($email, '@', true), 0, 100);
    db()->prepare(
        'INSERT INTO users (firebase_uid, name, email) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE firebase_uid = VALUES(firebase_uid)'
    )->execute([$account['localId'], $name, $email]);

    $find = db()->prepare('SELECT id, name, email, role FROM users WHERE firebase_uid = ?');
    $find->execute([$account['localId']]);
    $user = $find->fetch();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    fail(500, 'Database error. Try again later.');
}

session_regenerate_id(true);
$_SESSION['user'] = $user;
echo json_encode(['redirect' => 'dashboard.php']);
