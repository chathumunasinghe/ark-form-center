<?php
function auth_open(string $title, string $sub, string $side = 'Everything for school, study & office', array $bullets = []): void { ?>
<div class="auth-wrap"><div class="container"><div class="auth-card mx-auto bg-white overflow-hidden"><div class="row g-0">
  <div class="col-lg-5 d-none d-lg-block"><div class="auth-side d-flex flex-column justify-content-center h-100">
    <img src="<?= site_logo('full') ?>" alt="ARK Form Center" class="auth-logo mb-4">
    <h2 class="h3 text-white"><?= e($side) ?></h2>
    <ul class="list-unstyled auth-points mt-3 mb-0"><?php foreach ($bullets as $b): ?><li><i class="bi bi-check-circle-fill"></i><span><?= e($b) ?></span></li><?php endforeach; ?></ul>
  </div></div>
  <div class="col-lg-7"><div class="p-4 p-md-5">
    <img src="<?= site_logo() ?>" alt="ARK Form Center" class="auth-logo-m d-lg-none">
    <h1 class="h2 mb-1"><?= e($title) ?></h1><p class="text-muted mb-4"><?= e($sub) ?></p>
<?php }
function auth_close(): void { echo '</div></div></div></div></div></div>'; }
function auth_field(string $id, string $label, string $icon, string $type = 'text', array $attr = [], string $help = '', string $feedback = ''): void {
    $inputName = (string)($attr['name'] ?? $id); unset($attr['name']);
    $a = ''; foreach ($attr as $k => $v) $a .= ' ' . $k . ($v === true ? '' : '="' . e($v) . '"'); ?>
    <label class="form-label" for="<?= e($id) ?>"><?= e($label) ?></label>
    <div class="input-group has-validation"><span class="input-group-text"><i class="bi bi-<?= e($icon) ?>"></i></span><input class="form-control form-control-lg" type="<?= e($type) ?>" id="<?= e($id) ?>" name="<?= e($inputName) ?>"<?= $a ?>><?php if ($type === 'password'): ?><button class="btn btn-outline-secondary" type="button" data-toggle-pass="#<?= e($id) ?>" aria-label="Show password"><i class="bi bi-eye"></i></button><?php endif; ?><div class="invalid-feedback"><?= e($feedback ?: 'This field is required.') ?></div></div>
    <?php if ($help): ?><div class="form-text"><?= e($help) ?></div><?php endif;
}
