<?php
require_once __DIR__ . '/_auth.php'; require_staff('customers');
if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    $action = post('action');
    if ($action === 'toggle' && can('customers') && current_user()['role'] !== 'support') {
        $pdo->prepare("UPDATE users SET status=IF(status='active','inactive','active') WHERE id=? AND role='customer'")->execute([$id]);
        log_activity('customer_toggle', 'users', $id, 'Changed customer account status');
        flash('success', 'Customer account status updated.');
    } elseif ($action === 'delete' && current_user()['role'] === 'admin') {
        $check = $pdo->prepare("SELECT id, full_name FROM users WHERE id=? AND role='customer' LIMIT 1");
        $check->execute([$id]); $customer = $check->fetch();
        if (!$customer) {
            flash('warning', 'Customer account was not found.');
        } else {
            $orders = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE user_id=?');
            $orders->execute([$id]);
            if ((int)$orders->fetchColumn() > 0) {
                flash('warning', 'This customer has order history. To preserve order and payment records, deactivate the account instead of deleting it.');
            } else {
                try {
                    $pdo->beginTransaction();
                    // Related OTP, reset, address, cart and wishlist records cascade;
                    // enquiry/review references are configured to become NULL.
                    $del = $pdo->prepare("DELETE FROM users WHERE id=? AND role='customer'");
                    $del->execute([$id]);
                    $pdo->commit();
                    log_activity('customer_delete', 'users', $id, 'Deleted customer account: ' . $customer['full_name']);
                    flash('success', 'Customer account deleted. Historical orders are never deleted.');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    error_log('Customer delete failed: ' . $e->getMessage());
                    flash('danger', 'The customer could not be deleted because related records still depend on this account. Deactivate it instead.');
                }
            }
        }
    } else {
        flash('warning', 'Your role does not have permission to perform this action.');
    }
    redirect('admin/customers.php');
}
$q = trim($_GET['q'] ?? ''); $w = "u.role='customer'"; $par = [];
if ($q !== '') { $w .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%"); }
$cnt = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $w"); $cnt->execute($par); $pg = paginate((int)$cnt->fetchColumn(), 15, (int)($_GET['page'] ?? 1));
$s = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) n, (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE user_id=u.id AND status<>'cancelled') spent FROM users u WHERE $w ORDER BY u.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"); $s->execute($par); $rows = $s->fetchAll();
admin_header('Customers', 'customers');
?>
<div class="card-a"><form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone"></div><div class="col-auto"><button class="btn btn-primary">Search</button></div></form>
<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Customer</th><th>Phone</th><th>Registered</th><th>Orders</th><th>Spent</th><th>Status</th><th class="text-end"></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><a class="fw-semibold" href="<?= admin_url('customer-view.php?id=' . $r['id']) ?>"><?= e($r['full_name']) ?></a><div class="small text-muted"><?= e($r['email']) ?></div></td><td><?= e($r['phone']) ?></td><td><?= dt($r['created_at'], 'd M Y') ?></td><td><?= (int)$r['n'] ?></td><td><?= money($r['spent']) ?></td>
<td><span class="badge text-bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($r['status']) ?></span></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= admin_url('customer-view.php?id=' . $r['id']) ?>">View</a>
<?php if (current_user()['role'] !== 'support'): ?><form method="post" class="d-inline" onsubmit="return confirm('Change this account’s status?')"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-<?= $r['status'] === 'active' ? 'warning' : 'success' ?>"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?><?php if (current_user()['role'] === 'admin'): ?><form method="post" class="d-inline" onsubmit="return confirm('Permanently delete this customer account? This cannot be undone. Accounts with order history will be protected.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete customer"><i class="bi bi-trash3"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5">No customers found</td></tr><?php endif; ?></tbody></table></div><div class="mt-3"><?= pager($pg) ?></div></div>
<?php admin_footer();
