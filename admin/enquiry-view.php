<?php
require_once __DIR__ . '/_auth.php'; require_staff('enquiries');
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT e.*, p.name pname, p.slug pslug, k.title ktitle, u.full_name hname FROM enquiries e LEFT JOIN products p ON p.id=e.product_id LEFT JOIN packages k ON k.id=e.package_id LEFT JOIN users u ON u.id=e.handled_by WHERE e.id=?'); $s->execute([$id]); $r = $s->fetch();
if (!$r) { flash('danger', 'Enquiry not found.'); redirect('admin/enquiries.php'); }
if (is_post()) {
    csrf_check(); $me = current_user(); $action = post('action');
    if ($action === 'delete') { $imgs=$pdo->prepare('SELECT image_path FROM enquiry_replies WHERE enquiry_id=?'); $imgs->execute([$id]); foreach($imgs->fetchAll(PDO::FETCH_COLUMN) as $imgPath) delete_upload($imgPath); $pdo->prepare('DELETE FROM enquiries WHERE id=?')->execute([$id]); log_activity('delete','enquiries',$id,'Deleted enquiry from '.$r['full_name']); flash('success','Message deleted.'); redirect('admin/enquiries.php'); }
    if ($action === 'reply') {
        $body = trim(post('reply_message')); $image = null;
        try {
            if ($body === '' && empty($_FILES['reply_image']['name'])) throw new RuntimeException('Write a reply or attach a photo.');
            if (mb_strlen($body, 'UTF-8') > 3000) throw new RuntimeException('Reply is too long (maximum 3000 characters).');
            if (!empty($_FILES['reply_image']['name'])) $image = upload_image('reply_image', 'messages');
            $pdo->prepare('INSERT INTO enquiry_replies (enquiry_id,user_id,author_type,message,image_path) VALUES (?,?,\'staff\',?,?)')->execute([$id,$me['id'],$body ?: 'Photo attachment',$image]);
            $pdo->prepare("UPDATE enquiries SET status='responded',handled_by=? WHERE id=?")->execute([$me['id'],$id]);
            if (!empty($r['email'])) {
                $safe = nl2br(e($body)); $imgHtml = $image ? '<p>A photo attachment is available in your account inbox under My Messages.</p>' : '';
                ark_send_mail($r['email'], 'Reply from ARK Form Center', '<div style="font-family:Arial,sans-serif;max-width:620px;margin:auto;padding:24px"><h2>ARK Form Center</h2><p>We have replied to your message:</p><div style="padding:16px;background:#f4f7fc;border-radius:12px">'.$safe.'</div>'.$imgHtml.'<p>Log in to your account to view the conversation.</p></div>');
            }
            log_activity('reply','enquiries',$id,'Replied to '.$r['full_name']); flash('success','Reply sent to the customer.');
        } catch (Throwable $e) { flash('danger', APP_DEBUG ? $e->getMessage() : 'Could not send reply. Check the image format and try again.'); }
        redirect('admin/enquiry-view.php?id='.$id.'#conversation');
    }
    $st = post('status');
    if (isset(ENQ_STATUS[$st])) { $pdo->prepare('UPDATE enquiries SET status=?, internal_notes=?, handled_by=? WHERE id=?')->execute([$st, post('internal_notes') ?: null, in_array($st, ['approved','responded','closed'], true) ? $me['id'] : $r['handled_by'], $id]); log_activity('enquiry', 'enquiries', $id, $r['full_name'] . ' → ' . $st); flash('success', 'Message status updated.'); }
    redirect('admin/enquiry-view.php?id=' . $id);
}
$replies = $pdo->prepare('SELECT r.*,u.full_name FROM enquiry_replies r LEFT JOIN users u ON u.id=r.user_id WHERE r.enquiry_id=? ORDER BY r.created_at'); $replies->execute([$id]); $replies = $replies->fetchAll();
admin_header('Customer message #' . $id, 'enquiries', '<a class="btn btn-light" href="' . admin_url('enquiries.php') . '"><i class="bi bi-arrow-left"></i> Back</a>');
?>
<div class="row g-3"><div class="col-lg-7"><div class="card-a mb-3">
  <div class="d-flex justify-content-between align-items-start gap-2"><div><span class="badge text-bg-primary mb-2">Customer message</span><h2 class="mb-1"><?= e($r['subject'] ?: ENQ_TYPES[$r['enquiry_type']]) ?></h2><div class="text-muted small"><?= dt($r['created_at']) ?></div></div><?= badge($r['status'], ENQ_STATUS) ?></div><hr>
  <?php if ($r['pname']): ?><div class="alert alert-info py-2"><i class="bi bi-box-seam"></i> Product: <a target="_blank" href="<?= url('product-details.php?slug=' . urlencode($r['pslug'])) ?>"><?= e($r['pname']) ?></a></div><?php endif; ?>
  <?php if ($r['ktitle']): ?><div class="alert alert-info py-2"><i class="bi bi-boxes"></i> Package: <?= e($r['ktitle']) ?></div><?php endif; ?>
  <p class="mb-0" style="white-space:pre-wrap"><?= e($r['message']) ?></p>
</div>
<section class="card-a" id="conversation"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="mb-0">Conversation</h2><span class="badge text-bg-light border"><?= count($replies) ?> replies</span></div>
  <div class="message-thread mb-4"><div class="thread-bubble customer-bubble"><div class="d-flex justify-content-between gap-2"><b><?= e($r['full_name']) ?></b><small class="text-muted"><?= dt($r['created_at']) ?></small></div><p class="mb-0 mt-2" style="white-space:pre-wrap"><?= e($r['message']) ?></p></div>
  <?php foreach ($replies as $reply): ?><div class="thread-bubble staff-bubble"><div class="d-flex justify-content-between gap-2"><b><i class="bi bi-shield-check me-1"></i><?= e($reply['full_name'] ?: 'ARK Support Team') ?></b><small class="text-muted"><?= dt($reply['created_at']) ?></small></div><p class="mb-0 mt-2" style="white-space:pre-wrap"><?= e($reply['message']) ?></p><?php if ($reply['image_path']): ?><a href="<?= url($reply['image_path']) ?>" target="_blank"><img class="thread-photo mt-3" src="<?= url($reply['image_path']) ?>" alt="Photo attachment"></a><?php endif; ?></div><?php endforeach; ?></div>
  <form method="post" enctype="multipart/form-data" class="reply-composer"><?= csrf_field() ?><input type="hidden" name="action" value="reply"><label class="form-label fw-bold">Reply to customer</label><textarea class="form-control mb-3" name="reply_message" rows="4" maxlength="3000" placeholder="Write a helpful reply..."></textarea><div class="d-flex flex-wrap align-items-center justify-content-between gap-2"><label class="btn btn-outline-secondary mb-0"><i class="bi bi-image me-1"></i> Attach photo <input type="file" name="reply_image" accept="image/jpeg,image/png,image/webp,image/gif" hidden></label><button class="btn btn-primary"><i class="bi bi-send me-1"></i> Send reply</button></div><div class="form-text mt-2">JPG, PNG, WEBP or GIF · maximum <?= (int)MAX_UPLOAD_MB ?> MB. The customer can view the reply in their account; an email alert is sent when an email address is available.</div></form>
</section></div>
<div class="col-lg-5"><div class="card-a mb-3"><h2>Customer details</h2><dl class="detail-list mb-0"><dt>Name</dt><dd><?= e($r['full_name']) ?></dd><dt>Phone</dt><dd><a href="tel:<?= e($r['phone']) ?>"><?= e($r['phone']) ?></a></dd><dt>Email</dt><dd><?= $r['email'] ? '<a href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a>' : '-' ?></dd><dt>Type</dt><dd><?= e(ENQ_TYPES[$r['enquiry_type']]) ?><?= $r['is_quotation'] ? ' · Quotation request' : '' ?></dd><dt>Handled by</dt><dd class="mb-0"><?= e($r['hname'] ?: '-') ?></dd></dl></div>
  <form method="post" class="card-a"><?= csrf_field() ?><h2>Message status</h2><label class="form-label">Status</label><select class="form-select mb-3" name="status"><?php foreach (ENQ_STATUS as $k => [$l]): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select><label class="form-label">Internal notes</label><textarea class="form-control mb-3" name="internal_notes" rows="4" placeholder="Staff only notes"><?= e($r['internal_notes']) ?></textarea><button class="btn btn-primary w-100">Save status</button></form>
  <form method="post" class="mt-2" onsubmit="return confirm('Permanently delete this message and its conversation?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn-outline-danger w-100"><i class="bi bi-trash"></i> Delete conversation</button></form>
</div></div>
<?php admin_footer(); ?>
