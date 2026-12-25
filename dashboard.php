<?php
require __DIR__ . '/includes/auth.php';
$user = require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard · TaskPay</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="panel">
    <div class="card">
      <h1>Hi, <?= e($user['name']) ?></h1>
      <p class="lead">Signed in as <?= e($user['email']) ?>. <a href="helper/feed.php">Find tasks</a> or <a href="poster/new.php">post a task</a>.</p>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-primary">Log out</button>
      </form>
    </div>
  </main>
</body>
</html>
