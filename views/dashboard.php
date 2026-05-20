<section class="heading-row">
  <div>
    <h1>Welcome, <?= h($_SESSION['full_name'] ?? '') ?></h1>
    <p class="muted">Select a psychometric test to begin or continue.</p>
  </div>
</section>

<section class="grid cards-grid">
  <?php foreach ($tests as $test): ?>
    <article class="card">
      <h2><?= h($test['name']) ?></h2>
      <p><?= h($test['description']) ?></p>
      <p class="meta">Duration: <?= h((string) $test['duration_minutes']) ?> minutes</p>
      <span class="status status-<?= h(strtolower(str_replace(' ', '-', $test['status']))) ?>"><?= h($test['status']) ?></span>
      <?php if (($test['status'] ?? '') !== 'Completed'): ?>
        <a class="btn top-gap" href="<?= h(url_for('/tests/' . $test['id'] . '/instructions')) ?>">Open Test</a>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
