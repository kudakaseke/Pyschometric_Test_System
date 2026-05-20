<section class="heading-row">
  <h1>Candidates</h1>
</section>

<section class="panel">
  <form method="get" action="<?= h(url_for('/admin/results')) ?>" class="search-row">
    <input type="search" name="search" placeholder="Search by candidate name or email" value="<?= h($search ?? '') ?>" />
    <button class="btn btn-secondary" type="submit">Search</button>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Average %</th>
          <th>Attempts</th>
          <th>Last Submitted</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($rows) === 0): ?>
          <tr><td colspan="5">No candidates found.</td></tr>
        <?php endif; ?>

        <?php foreach ($rows as $row): ?>
          <tr>
            <td>
              <a href="<?= h(url_for('/admin/results/' . $row['user_id'])) ?>"><?= h($row['full_name']) ?></a>
            </td>
            <td><?= h($row['email']) ?></td>
            <td>
              <?php if (isset($row['average_percentage']) && $row['average_percentage'] !== null): ?>
                <?= h((string) $row['average_percentage']) ?>%
              <?php else: ?>
                N/A
              <?php endif; ?>
            </td>
            <td><?= h((string) ($row['attempts_count'] ?? 0)) ?></td>
            <td><?= h($row['last_submitted_at'] ?? '-') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
