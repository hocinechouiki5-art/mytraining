<?php
require __DIR__ . '/../../src/bootstrap.php';
if (!empty($_SESSION['admin'])) go('/admin/');
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $ip = $_SERVER['REMOTE_ADDR'];
    q('DELETE FROM attempts WHERE attempted_at < ?', [time() - 900]);
    if (q('SELECT COUNT(*) FROM attempts WHERE ip=?', [$ip])->fetchColumn() >= 5) {
        $err[] = 'Too many attempts. Try again in 15 minutes.';
    } else {
        $a = q('SELECT * FROM admins WHERE username=?', [post('username')])->fetch();
        if ($a && password_verify((string)($_POST['password'] ?? ''), $a['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = $a['username'];
            q('DELETE FROM attempts WHERE ip=?', [$ip]);
            go('/admin/');
        }
        q('INSERT INTO attempts VALUES (?,?)', [$ip, time()]);
        $err[] = 'Wrong username or password.';
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin portal | MyTraining</title>
<link rel="stylesheet" href="/assets/style.css"></head><body class="portal">
<div class="aside"><a class="logo" href="/">MyTraining</a><h1>Admin portal</h1><p>Manage registrations and messages.</p></div>
<div class="login">
  <form method="post"><?= csrf() ?><h2>Sign in</h2><?php show_errors($err) ?>
    <label>Username<input name="username" autocomplete="username" required autofocus></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn">Sign in</button>
  </form>
</div></body></html>
