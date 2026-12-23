<?php
require __DIR__ . '/../../src/bootstrap.php';
require_admin();
$id = (int)($_GET['id'] ?? 0);
$d = q('SELECT last_name, first_name, national_id, email, level FROM users WHERE id=?', [$id])->fetch();
if (!$d) go('/admin/');
$m = q('SELECT module_id FROM enrollments WHERE user_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN);
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$d, $m, $err] = read_registration();
    if (!$err) {
        try { save_student($d, $m, $id); go('/admin/'); }
        catch (PDOException $x) { $db->rollBack(); $err[] = 'This ID number or email is already in use.'; }
    }
}
page_header('Edit', true); ?>
<section class="narrow"><h1>Edit student</h1><?php show_errors($err); registration_form($d, $m, 'Save'); ?></section>
<?php page_footer();
