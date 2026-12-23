<?php
require __DIR__ . '/../../src/bootstrap.php';
require_admin();
page_header('Messages', true); ?>
<section class="narrow"><h1>Messages</h1>
<?php $all = q('SELECT * FROM messages ORDER BY id DESC')->fetchAll();
foreach ($all as $x): ?>
<article class="card"><h3><?= e($x['name']) ?></h3><p><a href="mailto:<?= e($x['email']) ?>"><?= e($x['email']) ?></a>, <?= e($x['sent_at']) ?> UTC</p><p><?= nl2br(e($x['message'])) ?></p></article>
<?php endforeach; if (!$all) echo '<p>No messages yet.</p>'; ?>
</section>
<?php page_footer();
