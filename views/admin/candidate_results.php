<section class="heading-row">
  <h1>Results: <?= h($candidate['full_name']) ?></h1>
  <p class="muted"><?= h($candidate['email']) ?></p>
  <p class="muted">
    Average percentage:
    <?php if (isset($average_percentage) && $average_percentage !== null): ?>
      <?= h((string) $average_percentage) ?>%
    <?php else: ?>
      N/A
    <?php endif; ?>
  </p>
</section>

<section class="panel">
  <a class="btn btn-secondary" href="<?= h(url_for('/admin/results')) ?>">Back to Candidates</a>
</section>

<section class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Test</th>
          <th>Status</th>
          <th>Score</th>
          <th>Submitted</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($rows) === 0): ?>
          <tr><td colspan="4">No results found.</td></tr>
        <?php endif; ?>

        <?php foreach ($rows as $row): ?>
          <tr>
            <td>
              <?php if (!empty($row['answer_url'])): ?>
                <a href="<?= h(url_for($row['answer_url'])) ?>"><?= h($row['test_name']) ?></a>
              <?php else: ?>
                <?= h($row['test_name']) ?>
              <?php endif; ?>
            </td>
            <td>
              <?php if (($row['status'] ?? '') === 'completed'): ?>
                Completed
              <?php elseif (($row['status'] ?? '') === 'in_progress'): ?>
                In Progress
              <?php else: ?>
                Not Started
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($row['score'])): ?>
                <?= h((string) $row['score']['correct']) ?>/<?= h((string) $row['score']['total']) ?> (<?= h((string) $row['score']['percentage']) ?>%)
              <?php else: ?>
                N/A
              <?php endif; ?>
            </td>
            <td><?= h($row['submitted_at'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
