<section class="panel">
  <h1><?= h($test['test_name']) ?></h1>
  <p><?= h($test['description']) ?></p>

  <div class="facts">
    <div><strong>Questions:</strong> <?= h((string) $question_count) ?></div>
    <div><strong>Time Allowed:</strong> <?= h((string) $test['duration_minutes']) ?> minutes</div>
    <div><strong>Format:</strong> Multiple-choice</div>
  </div>

  <?php if (!empty($is_locked)): ?>
    <div class="alert alert-error">This test is already completed and cannot be retaken.</div>
    <a class="btn btn-secondary" href="<?= h(url_for('/my-results')) ?>">View My Results</a>
    <a class="btn btn-secondary" href="<?= h(url_for('/dashboard')) ?>">Back to Dashboard</a>
  <?php elseif (($attempt_status ?? 'not_started') === 'in_progress' && !empty($resume_attempt_id)): ?>
    <div class="alert alert-success">You already have an in-progress attempt for this test.</div>
    <a class="btn" href="<?= h(url_for('/attempts/' . $resume_attempt_id . '/question/1')) ?>">Continue Test</a>
    <a class="btn btn-secondary" href="<?= h(url_for('/dashboard')) ?>">Back to Dashboard</a>
  <?php else: ?>
    <form method="post" action="<?= h(url_for('/tests/' . $test['test_id'] . '/start')) ?>">
      <button class="btn" type="submit">Start Test</button>
      <a class="btn btn-secondary" href="<?= h(url_for('/dashboard')) ?>">Back to Dashboard</a>
    </form>
  <?php endif; ?>
</section>
