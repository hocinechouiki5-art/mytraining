<?php
require __DIR__ . '/../../src/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    q('DELETE FROM users WHERE id=?', [(int)post('id')]);
    go('/admin/');
}
$s = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$rows = q("SELECT u.*, GROUP_CONCAT(m.name, ', ') AS modules FROM users u
    LEFT JOIN enrollments i ON i.user_id=u.id LEFT JOIN modules m ON m.id=i.module_id
    WHERE u.email LIKE ? OR u.national_id LIKE ? GROUP BY u.id ORDER BY u.last_name", ["%$s%", "%$s%"])->fetchAll();
page_header('Students', true); ?>
<section><h1>Students</h1>
<div class="stats">
  <p><b><?= q('SELECT COUNT(*) FROM users')->fetchColumn() ?></b>Total</p>
  <?php foreach (q('SELECT m.name, COUNT(i.user_id) n FROM modules m LEFT JOIN enrollments i ON i.module_id=m.id GROUP BY m.id') as $x): ?>
  <p><b><?= $x['n'] ?></b><?= e($x['name']) ?></p><?php endforeach ?>
</div>
<form class="search"><input name="q" value="<?= e($s) ?>" placeholder="Email or ID number" aria-label="Search"><button class="btn">Search</button></form>
<div class="scroll"><table>
<tr><th>Name</th><th>ID number</th><th>Email</th><th>Level</th><th>Modules</th><th>Actions</th></tr>
<?php foreach ($rows as $u): ?>
<tr><td><?= e($u['last_name'] . ' ' . $u['first_name']) ?></td><td><?= e($u['national_id']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['level']) ?></td><td><?= e($u['modules']) ?></td>
<td class="actions"><a href="/admin/edit.php?id=<?= $u['id'] ?>">Edit</a>
<form method="post" data-confirm="Delete this student?"><?= csrf() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="link danger">Delete</button></form></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="6">No students found.</td></tr>'; ?>
</table></div></section>
<?php page_footer();
