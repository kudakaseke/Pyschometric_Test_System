<section class="panel center-panel">
  <h1>Login</h1>
  <p class="muted">Use your authorised email and password to continue.</p>

  <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= h(url_for('/login')) ?>" class="stack">
    <label>
      Email
      <input type="email" name="email" value="<?= h($email ?? '') ?>" required />
    </label>

    <label>
      Password
      <input type="password" name="password" required />
    </label>

    <button class="btn" type="submit">Sign In</button>
  </form>

  <div class="muted small top-gap">
    Demo admin: <code>admin@psychometric.local</code> / <code>System123</code><br />
    Demo candidate: <code>candidate@psychometric.local</code> / <code>Demo123</code><br />
    Password format for users: <code>FirstName123</code>
  </div>
</section>
