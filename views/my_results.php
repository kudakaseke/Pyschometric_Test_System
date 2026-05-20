<section class="heading-row">
  <h1>My Results</h1>
</section>

<section class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Test</th>
          <th>Status</th>
          <th>Score</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($rows) === 0): ?>
          <tr><td colspan="3">No attempts yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= h($row['test_name']) ?></td>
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
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
