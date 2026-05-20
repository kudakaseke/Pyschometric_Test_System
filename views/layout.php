<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= h($title) ?> | Psychometric Test System</title>
    <link rel="stylesheet" href="<?= h(url_for('/public/styles.css')) ?>" />
  </head>
  <body>
    <header class="site-header">
      <div class="container header-inner">
        <a class="brand" href="<?= h(url_for('/')) ?>">Psychometric Test System</a>
        <nav>
          <?php if (isset($_SESSION['user_id'])): ?>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
              <a href="<?= h(url_for('/admin')) ?>">Admin</a>
              <a href="<?= h(url_for('/admin/users')) ?>">Users</a>
              <a href="<?= h(url_for('/admin/results')) ?>">Results</a>
            <?php else: ?>
              <a href="<?= h(url_for('/dashboard')) ?>">Dashboard</a>
              <a href="<?= h(url_for('/my-results')) ?>">My Results</a>
            <?php endif; ?>
            <form class="inline-form" method="post" action="<?= h(url_for('/logout')) ?>">
              <button type="submit" class="btn-link">Logout</button>
            </form>
          <?php else: ?>
            <a href="<?= h(url_for('/login')) ?>">Login</a>
          <?php endif; ?>
        </nav>
      </div>
    </header>
    <main class="container main-content">
      <?php require $contentView; ?>
    </main>
  </body>
</html>
