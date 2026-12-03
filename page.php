<?php
require_once __DIR__ . '/includes/init.php';
$st = $pdo->prepare("SELECT * FROM pages WHERE slug=? AND status='published'"); $st->execute([$_GET['slug'] ?? '']); $pg = $st->fetch();
if (!$pg) { http_response_code(404); $pageTitle = 'Page not found'; require __DIR__ . '/includes/header.php'; page_hero('Page not found'); echo '<div class="container section"><a class="btn btn-primary" href="' . url('index.php') . '">Back home</a></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$pageTitle = html_entity_decode($pg['title']); $metaDesc = (string)$pg['meta_description'];
require __DIR__ . '/includes/header.php';
page_hero($pageTitle);
?>
<section class="section"><div class="container"><div class="panel p-4 p-md-5 prose"><?= $pg['content'] /* trusted: edited only by admin users */ ?><p class="small text-muted mt-4 mb-0">Last updated: <?= dt($pg['updated_at'] ?: date('Y-m-d'), 'd M Y') ?></p></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
