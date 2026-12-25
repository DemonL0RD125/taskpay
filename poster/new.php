<?php
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/layout.php';
$user = require_login('../');
$categories = categories();
$error = '';
$in = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = filter_var($in('amount'), FILTER_VALIDATE_FLOAT);
    $date = $in('task_date');
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    $category = (int) $in('category');

    if (!csrf_ok($in('csrf'))) $error = 'Page expired. Submit again.';
    elseif ($in('title') === '' || $in('description') === '' || $in('location') === '') $error = 'Fill in title, description and location.';
    elseif (mb_strlen($in('title')) > 150 || mb_strlen($in('location')) > 150 || mb_strlen($in('description')) > 3000) $error = 'Text is too long.';
    elseif ($amount === false || $amount < 1 || $amount > 100000) $error = 'Amount must be ₱1 to ₱100,000.';
    elseif (!in_array($in('payment_method'), ['gcash', 'cash'], true)) $error = 'Choose a payment method.';
    elseif (!in_array($category, array_column($categories, 'id'))) $error = 'Choose a category.';
    elseif ($date !== '' && (!$parsed || $parsed->format('Y-m-d') !== $date)) $error = 'Invalid date.';
    else {
        db()->prepare('INSERT INTO tasks (poster_id, title, description, category, location, task_date, amount, payment_method) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$user['id'], $in('title'), $in('description'), $category, $in('location'), $date ?: null, $amount, $in('payment_method')]);
        header('Location: ../helper/task.php?id=' . db()->lastInsertId());
        exit;
    }
}

page_start('Post a task', '../');
?>
<p class="error" role="alert"><?= e($error) ?></p>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
  <label class="field">Title <input name="title" maxlength="150" required value="<?= e($in('title')) ?>"></label>
  <label class="field">Description <textarea name="description" rows="4" maxlength="3000" required><?= e($in('description')) ?></textarea></label>
  <label class="field">Category <select name="category" required>
    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $in('category') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?>
  </select></label>
  <label class="field">Location <input name="location" maxlength="150" required value="<?= e($in('location')) ?>"></label>
  <label class="field">Date (optional) <input type="date" name="task_date" value="<?= e($in('task_date')) ?>"></label>
  <label class="field">Amount (₱) <input type="number" name="amount" min="1" max="100000" step="0.01" required value="<?= e($in('amount')) ?>"></label>
  <label class="field">Payment <select name="payment_method">
    <option value="cash">Cash on hand</option>
    <option value="gcash" <?= $in('payment_method') === 'gcash' ? 'selected' : '' ?>>GCash</option>
  </select></label>
  <button class="btn btn-primary">Post task</button>
</form>
<?php page_end();
