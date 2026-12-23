<?php
require __DIR__ . '/../src/bootstrap.php';
$d = []; $m = []; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$d, $m, $err] = read_registration();
    if (!$err) {
        try { save_student($d, $m); go('/register.php?ok=1'); }
        catch (PDOException $x) { $db->rollBack(); $err[] = 'This ID number or email is already registered.'; }
    }
}
page_header('Registration'); ?>
<section class="narrow"><h1>Registration</h1>
<?php if (isset($_GET['ok'])): ?>
  <p class="alert good">Your registration has been saved.</p><a class="btn" href="/">Back to home</a>
<?php else: show_errors($err); registration_form($d, $m, 'Register'); endif ?>
</section>
<?php page_footer();
