<section class="panel center-panel">
  <h1>Submission Recorded</h1>
  <p>Your responses for <strong><?= h($test['test_name']) ?></strong> have been saved.</p>
  <p class="muted">Submitted at: <?= h($attempt['submitted_at'] ?? 'Not submitted yet') ?></p>

  <?php if (!empty($attempt['score'])): ?>
    <div class="score-box">
      <p><strong>Score:</strong> <?= h((string) $attempt['score']['correct']) ?> / <?= h((string) $attempt['score']['total']) ?></p>
      <p><strong>Percentage:</strong> <?= h((string) $attempt['score']['percentage']) ?>%</p>
    </div>
  <?php else: ?>
    <p class="muted">This assessment records responses for later interpretation.</p>
  <?php endif; ?>

  <a class="btn" href="<?= h(url_for('/dashboard')) ?>">Back to Dashboard</a>
</section>
