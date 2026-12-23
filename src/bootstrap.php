<?php
// Loaded by every page: session, SQLite database, security, layout
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

const LEVELS = ['L1', 'L2', 'L3', 'M1', 'M2'];

$db = new PDO('sqlite:' . __DIR__ . '/../data/mytraining.sqlite', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec("
CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, last_name TEXT, first_name TEXT, national_id TEXT UNIQUE, email TEXT UNIQUE, level TEXT);
CREATE TABLE IF NOT EXISTS modules (id INTEGER PRIMARY KEY, name TEXT UNIQUE, topics TEXT);
CREATE TABLE IF NOT EXISTS enrollments (
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    module_id INTEGER REFERENCES modules(id), PRIMARY KEY (user_id, module_id));
CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT);
CREATE TABLE IF NOT EXISTS messages (id INTEGER PRIMARY KEY, name TEXT, email TEXT, message TEXT, sent_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS attempts (ip TEXT, attempted_at INTEGER);
INSERT OR IGNORE INTO modules VALUES
 (1,'Web Development','HTML, CSS, PHP'), (2,'Databases','MySQL, PostgreSQL'),
 (3,'Python and Algorithms','Python, Data Science'), (4,'Computer Security','Cybersecurity, Cryptography'),
 (5,'Mobile Development','iOS, Android');
");

// Runs a prepared statement (prevents SQL injection)
function q(string $sql, array $p = []): PDOStatement {
    global $db;
    $s = $db->prepare($sql);
    $s->execute($p);
    return $s;
}
// Escapes displayed text (prevents XSS)
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function go(string $url): never { header("Location: $url"); exit; }

// CSRF token: checks that the form comes from our site
function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf'))) { http_response_code(403); exit('Session expired, reload the page.'); }
}
function require_admin(): void { if (empty($_SESSION['admin'])) go('/admin/login.php'); }

// Validation shared by registration and editing
function read_registration(): array {
    $d = ['last_name' => post('last_name'), 'first_name' => post('first_name'), 'national_id' => post('national_id'), 'email' => post('email'), 'level' => post('level')];
    $m = array_values(array_unique(array_map('intval', (array)($_POST['modules'] ?? []))));
    $err = [];
    foreach (['last_name', 'first_name'] as $k)
        if (!preg_match('/^[\p{L} \'-]{2,50}$/u', $d[$k])) $err[] = ($k === 'last_name' ? 'Last name' : 'First name') . ' must be 2 to 50 letters.';
    if (!preg_match('/^\d{8}$/', $d['national_id'])) $err[] = 'The ID card number must be 8 digits.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Invalid email.';
    if (!in_array($d['level'], LEVELS, true)) $err[] = 'Choose a level.';
    if (count($m) < 1 || count($m) > 2 || array_diff($m, [1, 2, 3, 4, 5])) $err[] = 'Choose 1 or 2 modules.';
    return [$d, $m, $err];
}
// Creates (id = null) or updates a student and their modules
function save_student(array $d, array $m, ?int $id = null): void {
    global $db;
    $db->beginTransaction();
    if ($id) {
        q('UPDATE users SET last_name=?, first_name=?, national_id=?, email=?, level=? WHERE id=?', [...array_values($d), $id]);
        q('DELETE FROM enrollments WHERE user_id=?', [$id]);
    } else {
        q('INSERT INTO users (last_name, first_name, national_id, email, level) VALUES (?,?,?,?,?)', array_values($d));
        $id = (int)$db->lastInsertId();
    }
    foreach ($m as $module) q('INSERT INTO enrollments VALUES (?,?)', [$id, $module]);
    $db->commit();
}

function registration_form(array $d, array $m, string $button): void { ?>
<form method="post" class="card"><?= csrf() ?>
  <div class="two">
    <label>Last name<input name="last_name" required value="<?= e($d['last_name'] ?? '') ?>"></label>
    <label>First name<input name="first_name" required value="<?= e($d['first_name'] ?? '') ?>"></label>
    <label>ID card number (8 digits)<input name="national_id" required pattern="\d{8}" inputmode="numeric" value="<?= e($d['national_id'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" required value="<?= e($d['email'] ?? '') ?>"></label>
  </div>
  <fieldset><legend>Level</legend><div class="chips">
    <?php foreach (LEVELS as $n): ?><label><input type="radio" name="level" value="<?= $n ?>" required <?= ($d['level'] ?? '') === $n ? 'checked' : '' ?>><span><?= $n ?></span></label><?php endforeach ?>
  </div></fieldset>
  <fieldset data-max="2"><legend>Modules (2 maximum)</legend><div class="chips">
    <?php foreach (q('SELECT * FROM modules') as $mod): ?><label><input type="checkbox" name="modules[]" value="<?= $mod['id'] ?>" <?= in_array($mod['id'], $m) ? 'checked' : '' ?>><span><?= e($mod['name']) ?></span></label><?php endforeach ?>
  </div></fieldset>
  <button class="btn"><?= e($button) ?></button>
</form>
<?php }

function page_header(string $title, bool $admin = false): void { ?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | MyTraining</title>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Figtree:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/style.css"></head><body>
<header class="nav"><a class="logo" href="<?= $admin ? '/admin/' : '/' ?>">MyTraining</a><nav>
<?php if ($admin): ?>
  <a href="/admin/">Students</a><a href="/admin/messages.php">Messages</a>
  <form method="post" action="/admin/logout.php"><?= csrf() ?><button class="link">Log out</button></form>
<?php else: ?>
  <a href="/#modules">Modules</a><a href="/#contact">Contact</a><a class="btn small" href="/register.php">Register</a>
<?php endif ?>
</nav></header><main>
<?php }
function page_footer(): void { echo '</main><footer>MyTraining © ' . date('Y') . '. University project.</footer><script src="/assets/app.js"></script></body></html>'; }
function show_errors(array $err): void { foreach ($err as $x) echo '<p class="alert bad">' . e($x) . '</p>'; }
