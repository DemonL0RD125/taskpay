<?php
function page_start(string $title, string $root = ''): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · TaskPay</title>
  <link rel="stylesheet" href="<?= $root ?>style.css">
</head>
<body>
  <nav class="nav" aria-label="Main">
    <a href="<?= $root ?>dashboard.php">TaskPay</a>
    <a href="<?= $root ?>helper/feed.php">Find tasks</a>
    <a href="<?= $root ?>poster/new.php">Post a task</a>
  </nav>
  <main class="page">
    <h1><?= e($title) ?></h1>
<?php }

function page_end(): void { echo '</main></body></html>'; }

function categories(): array {
    return db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
}
