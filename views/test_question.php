<section class="panel">
  <div class="question-header">
    <div>
      <h1><?= h($test['test_name']) ?></h1>
      <p class="muted">Question <?= h((string) $position) ?> of <?= h((string) $total_questions) ?></p>
    </div>
    <div class="timer" data-expires-at="<?= h($expires_at) ?>">
      <span class="timer-label">Time Left</span>
      <span class="timer-value" id="timeLeft">--:--</span>
    </div>
  </div>

  <form method="post" action="<?= h(url_for('/attempts/' . $attempt['attempt_id'] . '/navigate')) ?>" class="stack" id="questionForm">
    <input type="hidden" name="position" value="<?= h((string) $position) ?>" />

    <h2><?= h($question['question_text']) ?></h2>

    <?php foreach (['A' => $question['option_a'], 'B' => $question['option_b'], 'C' => $question['option_c'], 'D' => $question['option_d']] as $key => $value): ?>
      <label class="option-row">
        <input type="radio" name="answer" value="<?= h($key) ?>" <?= ($selected_answer ?? '') === $key ? 'checked' : '' ?> />
        <span><strong><?= h($key) ?>.</strong> <?= h($value) ?></span>
      </label>
    <?php endforeach; ?>

    <div class="actions">
      <button class="btn btn-secondary" name="action" value="previous" type="submit" <?= $position === 1 ? 'disabled' : '' ?>>Previous</button>
      <?php if ($position < $total_questions): ?>
        <button class="btn" name="action" value="next" type="submit">Next</button>
      <?php else: ?>
        <button class="btn" name="action" value="submit" type="submit">Submit Test</button>
      <?php endif; ?>
    </div>
  </form>

  <form method="post" action="<?= h(url_for('/attempts/' . $attempt['attempt_id'] . '/auto-submit')) ?>" id="autoSubmitForm"></form>
</section>

<script>
  (function () {
    const timerBox = document.querySelector('.timer[data-expires-at]');
    const timeDisplay = document.getElementById('timeLeft');
    const autoSubmitForm = document.getElementById('autoSubmitForm');

    if (!timerBox || !timeDisplay || !autoSubmitForm) return;

    const expiresAt = new Date(timerBox.getAttribute('data-expires-at')).getTime();
    if (Number.isNaN(expiresAt)) {
      timeDisplay.textContent = '00:00';
      return;
    }

    function formatTime(totalSeconds) {
      const mins = String(Math.floor(totalSeconds / 60)).padStart(2, '0');
      const secs = String(Math.max(0, totalSeconds % 60)).padStart(2, '0');
      return mins + ':' + secs;
    }

    function tick() {
      const remaining = Math.floor((expiresAt - Date.now()) / 1000);
      if (remaining <= 0) {
        timeDisplay.textContent = '00:00';
        autoSubmitForm.submit();
        return;
      }
      timeDisplay.textContent = formatTime(remaining);
    }

    tick();
    setInterval(tick, 1000);
  })();
</script>
