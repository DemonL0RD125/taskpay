<?php
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/layout.php';
$user = require_login('../');
$id = (int) ($_GET['id'] ?? 0);

$find = db()->prepare('SELECT t.*, u.name AS poster FROM tasks t JOIN users u ON u.id = t.poster_id WHERE t.id = ?');
$find->execute([$id]);
$task = $find->fetch();
if (!$task) { http_response_code(404); page_start('Task not found', '../'); page_end(); exit; }

$own = $task['poster_id'] == $user['id'];
$can = !$own && $task['status'] === 'open';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can) {
    $message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
    if (!csrf_ok($_POST['csrf'] ?? null)) $error = 'Page expired. Submit again.';
    elseif (mb_strlen($message) > 1000) $error = 'Message is too long.';
    else {
        $add = db()->prepare('INSERT IGNORE INTO applications (task_id, helper_id, message) VALUES (?,?,?)');
        $add->execute([$id, $user['id'], $message]);
        if ($add->rowCount()) {
            db()->prepare('INSERT INTO notifications (user_id, message) VALUES (?,?)')
                ->execute([$task['poster_id'], mb_substr('New application: ' . $task['title'], 0, 255)]);
        }
        header('Location: task.php?id=' . $id);
        exit;
    }
}

$check = db()->prepare('SELECT 1 FROM applications WHERE task_id = ? AND helper_id = ?');
$check->execute([$id, $user['id']]);
$applied = (bool) $check->fetch();

page_start($task['title'], '../');
?>
<p><strong>₱<?= number_format($task['amount'], 2) ?></strong> · <?= $task['payment_method'] === 'gcash' ? 'GCash' : 'Cash on hand' ?></p>
<p><?= e($task['location']) ?><?= $task['task_date'] ? ' · ' . e($task['task_date']) : '' ?> · Posted by <?= e($task['poster']) ?></p>
<p class="task"><?= nl2br(e($task['description'])) ?></p>
<p class="error" role="alert"><?= e($error) ?></p>
<?php if ($own): ?><p>This is your task.</p>
<?php elseif ($applied): ?><p role="status">You applied. Wait for the poster to choose.</p>
<?php elseif ($can): ?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label class="field">Message (optional) <textarea name="message" rows="3" maxlength="1000"></textarea></label>
  <button class="btn btn-primary">Apply</button>
</form>
<?php else: ?><p>This task is no longer open.</p><?php endif ?>
<?php page_end();
