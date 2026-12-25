<?php
require_once __DIR__ . '/db.php';

// Sessions live in MySQL: Vercel instances do not share files.
class DbSession implements SessionHandlerInterface {
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string {
        $q = db()->prepare('SELECT data FROM sessions WHERE id = ? AND expires > ?');
        $q->execute([$id, time()]);
        return (string) $q->fetchColumn();
    }
    public function write(string $id, string $data): bool {
        return db()->prepare('REPLACE INTO sessions (id, data, expires) VALUES (?,?,?)')->execute([$id, $data, time() + 86400]);
    }
    public function destroy(string $id): bool {
        return db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
    }
    public function gc(int $max): int|false {
        $q = db()->prepare('DELETE FROM sessions WHERE expires <= ?');
        $q->execute([time()]);
        return $q->rowCount();
    }
}
session_set_save_handler(new DbSession(), true);
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) || getenv('VERCEL'),
]);
session_start();

function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_ok(?string $token): bool {
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function require_login(string $root = ''): array {
    if (empty($_SESSION['user'])) {
        header('Location: ' . $root . 'index.php');
        exit;
    }
    return $_SESSION['user'];
}

function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
