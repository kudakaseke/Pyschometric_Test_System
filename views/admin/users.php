<section class="heading-row">
  <h1>Manage Authorised Users</h1>
</section>

<section class="panel">
  <?php if (!empty($error) || !empty($query['error'])): ?>
    <div class="alert alert-error"><?= h($error ?: $query['error']) ?></div>
  <?php endif; ?>
  <?php if (!empty($query['success']) || !empty($query['removed'])): ?>
    <div class="alert alert-success">User list updated successfully.</div>
  <?php endif; ?>

  <h2>Add User</h2>
  <p class="muted small">Default password is automatically set to <code>FirstName123</code>.</p>
  <form method="post" action="<?= h(url_for('/admin/users')) ?>" class="grid form-grid">
    <label>
      Name
      <input name="firstName" required />
    </label>
    <label>
      Surname
      <input name="surname" required />
    </label>
    <label>
      Email
      <input name="email" type="email" required />
    </label>
    <button class="btn" type="submit">Add Authorised User</button>
  </form>
</section>

<section class="panel">
  <h2>Users</h2>
  <form method="get" action="<?= h(url_for('/admin/users')) ?>" class="search-row">
    <input type="search" name="search" placeholder="Search by name or email" value="<?= h($search ?? '') ?>" />
    <button class="btn btn-secondary" type="submit">Search</button>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Authorised</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $user): ?>
          <tr>
            <td><?= h($user['full_name']) ?></td>
            <td><?= h($user['email']) ?></td>
            <td><?= h($user['role']) ?></td>
            <td><?= h((int) $user['is_authorised'] === 1 ? 'Yes' : 'No') ?></td>
            <td>
              <?php if ($user['role'] !== 'admin'): ?>
                <form method="post" action="<?= h(url_for('/admin/users/' . $user['user_id'] . '/remove')) ?>" onsubmit="return confirm('Remove this user?')">
                  <button class="btn-danger" type="submit">Remove</button>
                </form>
              <?php else: ?>
                <span class="muted">Protected</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
