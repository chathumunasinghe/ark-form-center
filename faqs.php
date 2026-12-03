<?php
require_once __DIR__ . '/includes/init.php';
$pageTitle = 'FAQs'; $faqs = $pdo->query("SELECT * FROM faqs WHERE status='published' ORDER BY display_order, id")->fetchAll();
require __DIR__ . '/includes/header.php';
page_hero('Frequently Asked Questions', [], 'Quick answers about products, prices, orders and more.');
?>
<section class="section"><div class="container"><div class="row g-5">
  <div class="col-lg-8">
    <input class="form-control form-control-lg mb-4" type="search" id="faqSearch" placeholder="Search questions…" aria-label="Search FAQs">
    <?php if (!$faqs): ?><div class="empty-state"><i class="bi bi-question-circle"></i><p class="mt-3">FAQs will be added soon.</p></div><?php endif; ?>
    <div class="accordion" id="faqAll"><?php foreach ($faqs as $i => $f): ?>
      <div class="accordion-item" data-faq="<?= e(mb_strtolower($f['question'] . ' ' . $f['answer'])) ?>"><h2 class="accordion-header"><button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#f<?= $i ?>"><?= e($f['question']) ?></button></h2>
      <div id="f<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faqAll"><div class="accordion-body"><?= nl2br(e($f['answer'])) ?></div></div></div>
    <?php endforeach; ?></div>
    <p id="faqNone" class="text-muted" hidden>No questions match your search.</p>
  </div>
  <div class="col-lg-4"><div class="panel text-center"><img class="rounded-4 mb-3" src="<?= asset('img/site/support.jpg') ?>" alt="" style="width:100%;height:220px;object-fit:cover"><h3 class="h5">Still need help?</h3><p class="text-muted">Our support team is happy to answer your questions.</p><a class="btn btn-primary" href="<?= url('contact.php') ?>">Contact us</a></div></div>
</div></div></section>
<script>document.getElementById('faqSearch')?.addEventListener('input',e=>{const q=e.target.value.toLowerCase().trim();let n=0;document.querySelectorAll('[data-faq]').forEach(i=>{const m=!q||i.dataset.faq.includes(q);i.hidden=!m;if(m)n++});document.getElementById('faqNone').hidden=n>0});</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
