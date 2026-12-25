<?php
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/layout.php';
require_login('../');
$get = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';

$sql = "SELECT id, title, location, amount, payment_method FROM tasks WHERE status = 'open'";
$args = [];
if ($get('category') !== '') { $sql .= ' AND category = ?'; $args[] = (int) $get('category'); }
if ($get('location') !== '') { $sql .= ' AND location LIKE ?'; $args[] = '%' . addcslashes($get('location'), '%_\\') . '%'; }
if ($get('min') !== '') { $sql .= ' AND amount >= ?'; $args[] = (float) $get('min'); }
$page = max(1, (int) $get('page'));
$sql .= ' ORDER BY id DESC LIMIT 21 OFFSET ' . (($page - 1) * 20);
$find = db()->prepare($sql);
$find->execute($args);
$tasks = $find->fetchAll();

page_start('Open tasks', '../');
?>
<form class="filters">
  <label>Category <select name="category"><option value="">All</option>
    <?php foreach (categories() as $c): ?><option value="<?= $c['id'] ?>" <?= $get('category') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?>
  </select></label>
  <label>Location <input name="location" value="<?= e($get('location')) ?>"></label>
  <label>Minimum ₱ <input type="number" name="min" min="0" value="<?= e($get('min')) ?>"></label>
  <button class="btn btn-primary">Filter</button>
</form>
<?php if (!$tasks): ?><p>No open tasks match. <a href="../poster/new.php">Post one</a>.</p><?php endif ?>
<?php foreach (array_slice($tasks, 0, 20) as $t): ?>
  <article class="task">
    <h2><a href="task.php?id=<?= $t['id'] ?>"><?= e($t['title']) ?></a></h2>
    <p><strong>₱<?= number_format($t['amount'], 2) ?></strong> · <?= $t['payment_method'] === 'gcash' ? 'GCash' : 'Cash' ?> · <?= e($t['location']) ?></p>
  </article>
<?php endforeach ?>
<?php if (count($tasks) > 20): ?><a href="?<?= e(http_build_query(['page' => $page + 1] + $_GET)) ?>">Older tasks</a><?php endif ?>
<?php page_end();
