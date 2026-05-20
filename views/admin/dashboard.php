<section class="heading-row">
  <h1>Admin Dashboard</h1>
</section>

<section class="grid stats-grid">
  <article class="stat-card">
    <h2><?= h((string) $stats['users']) ?></h2>
    <p>Candidate Users</p>
  </article>
  <article class="stat-card">
    <h2><?= h((string) $stats['tests']) ?></h2>
    <p>Available Tests</p>
  </article>
  <article class="stat-card">
    <h2><?= h((string) $stats['submissions']) ?></h2>
    <p>Users Completed All 8 Tests</p>
  </article>
  <article class="stat-card">
    <h2><?= h((string) $stats['in_progress']) ?></h2>
    <p>In Progress Attempts</p>
  </article>
</section>

<section class="panel">
  <p>Use the navigation above to manage authorised users and review submitted assessments.</p>
</section>
