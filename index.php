<?php
require __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <title>Log in · TaskPay</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="shell">
    <aside class="brand">
      <p class="logo">TaskPay</p>
      <div>
        <p class="pitch">Local help, paid directly.</p>
        <p class="sub">Post a task or pick one up nearby. Pay by GCash or cash on hand.</p>
      </div>
      <figure class="ticket">
        <figcaption>Example task</figcaption>
        <p class="ticket-title">Carry groceries up 3 floors</p>
        <p class="ticket-row"><strong>₱150</strong><span>Cash on hand</span></p>
      </figure>
    </aside>

    <section class="panel">
      <div class="card">
        <h1 id="title" tabindex="-1">Welcome back</h1>
        <p id="lead" class="lead">Log in with your Gmail account.</p>

        <button type="button" id="google" class="btn btn-google">
          <svg aria-hidden="true" viewBox="0 0 48 48" width="20" height="20"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.600l6.8-6.800C35.800 2.400 30.300 0 24 0 14.600 0 6.500 5.400 2.600 13.200l7.900 6.200C12.400 13.700 17.700 9.500 24 9.500z"/><path fill="#4285F4" d="M47 24.500c0-1.600-.2-3.100-.4-4.500H24v9h12.900c-.6 3-2.300 5.500-4.800 7.200l7.700 6C44.400 38 47 31.800 47 24.500z"/><path fill="#FBBC05" d="M10.500 28.600a14.500 14.500 0 0 1 0-9.200l-7.900-6.2a24 24 0 0 0 0 21.600z"/><path fill="#34A853" d="M24 48c6.500 0 11.9-2.100 15.9-5.800l-7.700-6c-2.200 1.500-4.900 2.300-8.200 2.300-6.300 0-11.6-4.200-13.500-9.900l-7.9 6.2C6.500 42.600 14.600 48 24 48z"/></svg>
          Continue with Google
        </button>
        <p class="divider" id="divider"><span>or</span></p>

        <form id="form" novalidate>
          <div class="field" data-views="signup">
            <label for="name">Full name</label>
            <input id="name" name="name" autocomplete="name">
            <p class="error" id="name-error"></p>
          </div>
          <div class="field" data-views="login signup forgot">
            <label for="email">Gmail address</label>
            <input id="email" name="email" type="email" autocomplete="username" placeholder="you@gmail.com">
            <p class="error" id="email-error"></p>
          </div>
          <div class="field" data-views="login signup">
            <div class="label-row">
              <label for="password">Password</label>
              <a href="#forgot" data-views="login">Forgot password?</a>
            </div>
            <div class="password">
              <input id="password" name="password" type="password">
              <button type="button" id="toggle" aria-pressed="false" aria-label="Show password">Show</button>
            </div>
            <p class="error" id="password-error"></p>
          </div>
          <div class="field" data-views="signup">
            <label for="confirm">Confirm password</label>
            <input id="confirm" name="confirm" type="password" autocomplete="new-password">
            <p class="error" id="confirm-error"></p>
          </div>
          <p id="status" class="status" role="status"></p>
          <button id="submit" class="btn btn-primary">Log in</button>
        </form>

        <p class="switch" data-views="login">New to TaskPay? <a href="#signup">Sign up</a></p>
        <p class="switch" data-views="signup forgot">Already have an account? <a href="#login">Log in</a></p>
      </div>
    </section>
  </main>
  <script type="module" src="script.js"></script>
</body>
</html>