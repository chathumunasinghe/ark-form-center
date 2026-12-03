<?php $qu = current_user(); ?>
<?php if ($qu && $qu['role'] === 'customer'): ?>
<div class="modal fade" id="quoteModal" tabindex="-1" aria-labelledby="quoteTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content needs-validation" method="post" action="<?= url('enquiry.php') ?>" novalidate>
    <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>"><input type="hidden" name="product_id"><input type="hidden" name="package_id"><input type="hidden" name="is_quotation" value="1"><input type="hidden" name="subject"><input type="hidden" name="enquiry_type" value="pricing">
    <div class="modal-header border-0 pb-0"><div><h5 class="modal-title" id="quoteTitle">Request a quote</h5><div class="small text-muted" data-quote-title></div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
      <div class="mb-3"><label class="form-label">Full name *</label><input class="form-control" name="full_name" required minlength="2" value="<?= e($qu['full_name'] ?? '') ?>"><div class="invalid-feedback">Please enter your name.</div></div>
      <div class="row g-3 mb-3"><div class="col-sm-6"><label class="form-label">Phone *</label><input class="form-control" name="phone" required value="<?= e($qu['phone'] ?? '') ?>"><div class="invalid-feedback">Enter a valid phone number.</div></div>
      <div class="col-sm-6"><label class="form-label">Email <small class="text-muted">(optional)</small></label><input class="form-control" type="email" name="email" value="<?= e($qu['email'] ?? '') ?>"></div></div>
      <div><label class="form-label">What do you need? *</label><textarea class="form-control" name="message" rows="4" required minlength="5" placeholder="Quantity, size, delivery needs…"></textarea><div class="invalid-feedback">Please tell us what you need.</div></div>
    </div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-ark"><i class="bi bi-send"></i> Send request</button></div>
  </form></div>
</div>
<?php endif; ?>
