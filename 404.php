<?php
require_once __DIR__ . '/includes/init.php';
http_response_code(404);
$pageTitle = 'Page not found';
require __DIR__ . '/includes/header.php';
page_hero('Page not found', [], 'The page you are looking for does not exist or may have moved.');
?>
<section class="section"><div class="container text-center">
  <p class="lead mb-4">Try the links below to find what you need.</p>
  <div class="d-flex gap-2 justify-content-center flex-wrap">
    <a class="btn btn-primary" href="<?= url('index.php') ?>"><i class="bi bi-house"></i> Home</a>
    <a class="btn btn-outline-primary" href="<?= url('products.php') ?>">Shop products</a>
    <a class="btn btn-outline-primary" href="<?= url('packages.php') ?>">Packages</a>
    <a class="btn btn-outline-primary" href="<?= url('contact.php') ?>">Contact us</a>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
