<?php
require __DIR__ . '/../src/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $v = [post('name'), post('email'), post('message')];
    $ok = $v[0] !== '' && filter_var($v[1], FILTER_VALIDATE_EMAIL) && $v[2] !== '' && strlen($v[2]) <= 8000;
    if ($ok) q('INSERT INTO messages (name, email, message) VALUES (?,?,?)', $v);
    go('/?sent=' . ($ok ? 1 : 0) . '#contact');
}
page_header('Home'); ?>
<section class="hero">
  <h1>Learn computer science, one module at a time.</h1>
  <p>Pick up to two online courses and register in minutes, from L1 to M2.</p>
  <a class="btn lime" href="/register.php">Register now</a>
</section>
<section id="modules"><h2>Modules</h2>
  <ul class="catalogue">
  <?php foreach (q('SELECT * FROM modules') as $m): ?><li><h3><?= e($m['name']) ?></h3><p><?= e($m['topics']) ?></p></li><?php endforeach ?>
  </ul>
</section>
<section id="contact" class="narrow"><h2>Have a question?</h2>
  <?php if (isset($_GET['sent'])) echo $_GET['sent'] === '1' ? '<p class="alert good">Message sent.</p>' : '<p class="alert bad">Fill in every field with a valid email.</p>'; ?>
  <form method="post" class="card"><?= csrf() ?>
    <label>Your name<input name="name" required maxlength="100"></label>
    <label>Your email<input type="email" name="email" required></label>
    <label>Message<textarea name="message" rows="5" required maxlength="2000"></textarea></label>
    <button class="btn">Send message</button>
  </form>
</section>
<?php page_footer();
