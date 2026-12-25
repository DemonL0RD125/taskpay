<?php
// XAMPP defaults. On InfinityFree, use the values from the control panel.
const DB_HOST = 'localhost';
const DB_NAME = 'taskpay';
const DB_USER = 'root';
const DB_PASS = '';
// Same public web key as firebase-config.js.
const FIREBASE_API_KEY = 'AIzaSyD9f54hYa-TfzAOgFeZJ1MbMMogyyPWtPk';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
header('Content-Type: application/json');
header('Cache-Control: no-store');

function respond(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body);
    exit;
}

function db(): PDO
{
    return new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

// Asks Firebase who owns the token. Invalid or expired tokens return null.
function firebaseUser(string $idToken): ?array
{
    $curl = curl_init('https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . FIREBASE_API_KEY);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['idToken' => $idToken]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false || $status !== 200) {
        return null;
    }
    return json_decode($response, true)['users'][0] ?? null;
}

// The page asks who is logged in and gets its CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respond(200, ['csrf' => $_SESSION['csrf'], 'user' => $_SESSION['user'] ?? null]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'Method not allowed.']);
}
if (!hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    respond(403, ['error' => 'Page expired. Reload and try again.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    respond(200, ['ok' => true]);
}

$idToken = $input['idToken'] ?? null;
if ($action !== 'login' || !is_string($idToken)) {
    respond(400, ['error' => 'Bad request.']);
}

$account = firebaseUser($idToken);
if ($account === null || !empty($account['disabled'])) {
    respond(401, ['error' => 'Could not verify your sign-in. Try again.']);
}
$email = strtolower($account['email'] ?? '');
if (empty($account['emailVerified']) || !str_ends_with($email, '@gmail.com')) {
    respond(403, ['error' => 'A verified @gmail.com account is required.']);
}
$name = mb_substr($account['displayName'] ?? strstr($email, '@', true), 0, 100);

try {
    $pdo = db();
    $pdo->prepare(
        'INSERT INTO users (firebase_uid, name, email) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email)'
    )->execute([$account['localId'], $name, $email]);

    $query = $pdo->prepare('SELECT id, name, email, role FROM users WHERE firebase_uid = ?');
    $query->execute([$account['localId']]);
    $user = $query->fetch();
} catch (PDOException $error) {
    error_log($error->getMessage());
    respond(500, ['error' => 'Database error. Try again later.']);
}

session_regenerate_id(true);
$_SESSION['user'] = $user;
respond(200, ['ok' => true]);