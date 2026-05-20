<section class="heading-row">
  <h1><?= h($test['test_name']) ?> Answers</h1>
  <p class="muted"><?= h($candidate['full_name']) ?> (<?= h($candidate['email']) ?>)</p>
</section>

<section class="panel">
  <a class="btn btn-secondary" href="<?= h(url_for($back_url)) ?>">Back to Candidate Results</a>
</section>

<section class="panel">
  <?php if (count($answers) === 0): ?>
    <p class="muted">No submitted answers found for this test.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Question</th>
            <th>Selected Answer</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($answers as $answer): ?>
            <tr>
              <td><?= h((string) $answer['question_order']) ?></td>
              <td><?= h($answer['question_text']) ?></td>
              <td><?= h($answer['selected_answer']) ?> - <?= h($answer['selected_text']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
