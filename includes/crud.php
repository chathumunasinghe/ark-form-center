<?php
/** Generic admin CRUD screen. See usage in admin/categories.php */
function crud_run(array $c): void {
    global $pdo; require_staff($c['perm']);
    $t = $c['table']; $self = basename($_SERVER['PHP_SELF']); $F = $c['fields'];
    $editing = isset($_GET['new']) || isset($_GET['edit']);
    $id = (int)($_GET['edit'] ?? 0); $row = null;
    if ($id) { $s = $pdo->prepare("SELECT * FROM `$t` WHERE id=? AND (" . ($c['where'] ?? '1') . ")"); $s->execute([$id]); $row = $s->fetch(); if (!$row) { flash('danger', 'Record not found.'); redirect('admin/' . $self); } }
    $errors = [];
    if (is_post()) {
        csrf_check(); $act = post('action');
        if ($act === 'delete') {
            $did = (int)post('id'); $s = $pdo->prepare("SELECT * FROM `$t` WHERE id=? AND (" . ($c['where'] ?? '1') . ")"); $s->execute([$did]); $r = $s->fetch();
            if ($r) {
                $guard = isset($c['can_delete']) ? $c['can_delete']($r) : true;
                if ($guard !== true) flash('danger', is_string($guard) ? $guard : 'This record cannot be deleted.');
                else { try { $pdo->prepare("DELETE FROM `$t` WHERE id=?")->execute([$did]); foreach ($F as $n => $f) if (($f['type'] ?? '') === 'image') delete_upload($r[$n] ?? null); log_activity('delete', $t, $did, $r[$c['label']] ?? ''); flash('success', 'Deleted.'); }
                      catch (PDOException $e) { flash('danger', 'Cannot delete: this record is in use.'); } }
            }
            redirect('admin/' . $self);
        }
        $data = []; $pid = (int)post('id');
        $old = null; if ($pid) { $s = $pdo->prepare("SELECT * FROM `$t` WHERE id=?"); $s->execute([$pid]); $old = $s->fetch(); }
        foreach ($F as $n => $f) {
            $type = $f['type'] ?? 'text'; $v = post($n);
            if ($type === 'checkbox') { $data[$n] = isset($_POST[$n]) ? 1 : 0; continue; }
            if ($type === 'image') { try { $data[$n] = upload_image($n, $c['image_dir'] ?? 'site', $old[$n] ?? null); } catch (RuntimeException $ex) { $errors[] = $f['label'] . ': ' . $ex->getMessage(); } continue; }
            if ($type === 'password') { if ($v !== '') { if ($m = strong_password($v)) $errors[] = $m; else $data[$n] = password_hash($v, PASSWORD_DEFAULT); } elseif (!$pid) $errors[] = 'Password is required.'; continue; }
            if (!empty($f['required']) && $v === '') $errors[] = $f['label'] . ' is required.';
            if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = $f['label'] . ' must be a valid email.';
            if (in_array($type, ['number', 'money'], true)) { $v = ($v === '') ? (isset($f['nullable']) ? null : ($f['default'] ?? 0)) : (is_numeric($v) ? $v : ($errors[] = $f['label'] . ' must be a number.')); }
            if ($type === 'select' && !isset($f['options'][$v])) { $errors[] = $f['label'] . ' has an invalid value.'; }
            if (in_array($type, ['date', 'datetime'], true) && $v === '') $v = null;
            if ($type === 'datetime' && $v) $v = str_replace('T', ' ', $v);
            if ($type === 'richtext' && $v !== '' && empty($f['html'])) $v = $v;
            $data[$n] = $v;
        }
        if (isset($c['slug'])) { $sf = $c['slug']; $data[$sf['field']] = unique_slug($t, (string)($data[$sf['from']] ?? 'item'), $pid ?: null, $sf['field']); }
        if (isset($c['validate']) && !$errors) { $m = $c['validate']($data, $pid); if ($m) $errors[] = $m; }
        if (!$errors) {
            if (isset($c['before_save'])) $c['before_save']($data, $pid);
            $cols = array_keys($data);
            try {
                if ($pid) { $pdo->prepare("UPDATE `$t` SET " . implode(',', array_map(fn($k) => "`$k`=?", $cols)) . ' WHERE id=?')->execute([...array_values($data), $pid]); log_activity('update', $t, $pid, (string)($data[$c['label']] ?? '')); flash('success', 'Saved changes.'); }
                else { $pdo->prepare("INSERT INTO `$t` (" . implode(',', array_map(fn($k) => "`$k`", $cols)) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($data)); $pid = (int)$pdo->lastInsertId(); log_activity('create', $t, $pid, (string)($data[$c['label']] ?? '')); flash('success', 'Created.'); }
                redirect('admin/' . $self);
            } catch (PDOException $ex) { $errors[] = (strpos($ex->getMessage(), 'Duplicate') !== false) ? 'A record with the same unique value already exists.' : 'Could not save the record.'; if (APP_DEBUG) $errors[] = $ex->getMessage(); }
        }
        $editing = true; $row = array_merge($row ?? [], $_POST); $id = $pid;
    }
    $actions = $editing ? '<a class="btn btn-light" href="' . admin_url($self) . '"><i class="bi bi-arrow-left"></i> Back</a>' : '<a class="btn btn-primary" href="' . admin_url($self . '?new=1') . '"><i class="bi bi-plus-lg"></i> Add ' . e($c['singular']) . '</a>';
    admin_header($c['title'], $c['perm'], $actions);
    if (!$editing && basename($self) === 'staff.php') {
        echo '<div class="row g-3 mb-4">'
          . '<div class="col-md-4"><div class="role-guide"><div class="role-icon"><i class="bi bi-shield-lock"></i></div><h3>Administrator</h3><p>Full access to all dashboard pages, staff accounts, roles and business settings.</p></div></div>'
          . '<div class="col-md-4"><div class="role-guide"><div class="role-icon"><i class="bi bi-briefcase"></i></div><h3>Manager</h3><p>Manage catalogue, packages, orders, enquiries, customers, website content and reports. Business settings and staff access remain restricted to administrators.</p></div></div>'
          . '<div class="col-md-4"><div class="role-guide"><div class="role-icon"><i class="bi bi-headset"></i></div><h3>Support</h3><p>Handle customer enquiries, order support and customer records. No catalogue, business settings or staff permissions.</p></div></div>'
          . '</div>';
    }
    if ($editing) {
        foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
        echo '<div class="card-a"><form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$id . '"><input type="hidden" name="action" value="save"><div class="row g-3">';
        foreach ($F as $n => $f) {
            $type = $f['type'] ?? 'text'; $val = $row[$n] ?? ($f['default'] ?? ''); $col = $f['col'] ?? 6; $req = !empty($f['required']) ? 'required' : '';
            echo '<div class="col-md-' . $col . '">';
            if ($type === 'checkbox') { echo '<div class="form-check form-switch mt-4"><input class="form-check-input" type="checkbox" role="switch" id="f_' . $n . '" name="' . $n . '" value="1" ' . ($val ? 'checked' : '') . '><label class="form-check-label" for="f_' . $n . '">' . e($f['label']) . '</label></div>'; }
            else {
                echo '<label class="form-label" for="f_' . $n . '">' . e($f['label']) . (!empty($f['required']) ? ' *' : '') . '</label>';
                if ($type === 'textarea' || $type === 'richtext') echo '<textarea class="form-control" id="f_' . $n . '" name="' . $n . '" rows="' . ($type === 'richtext' ? 12 : 3) . '" ' . $req . '>' . e($val) . '</textarea>';
                elseif ($type === 'select') { echo '<select class="form-select" id="f_' . $n . '" name="' . $n . '">'; foreach ($f['options'] as $k => $lb) echo '<option value="' . e($k) . '" ' . ((string)$val === (string)$k ? 'selected' : '') . '>' . e($lb) . '</option>'; echo '</select>'; }
                elseif ($type === 'image') { if ($val) echo '<div class="mb-2"><img src="' . img((string)$val) . '" style="height:70px;border-radius:.6rem"></div>'; echo '<input class="form-control" type="file" id="f_' . $n . '" name="' . $n . '" accept="image/jpeg,image/png,image/webp,image/gif">'; }
                elseif ($type === 'password') echo '<input class="form-control" type="password" id="f_' . $n . '" name="' . $n . '" autocomplete="new-password" ' . ($id ? '' : 'required') . ' minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="At least 8 characters with uppercase, lowercase, a number and a symbol">';
                else { $it = ['number' => 'number', 'money' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'email' => 'email'][$type] ?? 'text'; if ($type === 'datetime' && $val) $val = date('Y-m-d\TH:i', strtotime((string)$val));
                    echo '<input class="form-control" type="' . $it . '" id="f_' . $n . '" name="' . $n . '" value="' . e($val) . '" ' . $req . ($type === 'money' ? ' step="0.01" min="0"' : ($type === 'number' ? ' step="1"' : '')) . '>'; }
                if (!empty($f['help'])) echo '<div class="form-text">' . e($f['help']) . '</div>';
            }
            echo '</div>';
        }
        echo '<div class="col-12 pt-2"><button class="btn btn-primary"><i class="bi bi-check2"></i> Save</button> <a class="btn btn-light" href="' . admin_url($self) . '">Cancel</a></div></div></form></div>';
    } else {
        $q = trim($_GET['q'] ?? ''); $where = '(' . ($c['where'] ?? '1') . ')'; $par = [];
        if ($q !== '' && !empty($c['search'])) { $where .= ' AND (' . implode(' OR ', array_map(fn($k) => "`$k` LIKE ?", $c['search'])) . ')'; $par = array_fill(0, count($c['search']), "%$q%"); }
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM `$t` WHERE $where"); $cnt->execute($par); $pg = paginate((int)$cnt->fetchColumn(), 15, (int)($_GET['page'] ?? 1));
        $s = $pdo->prepare("SELECT * FROM `$t` WHERE $where ORDER BY " . ($c['order'] ?? 'id DESC') . " LIMIT {$pg['per']} OFFSET {$pg['offset']}"); $s->execute($par); $rows = $s->fetchAll();
        echo '<div class="card-a"><form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="' . e($q) . '" placeholder="Search…"></div><div class="col-auto"><button class="btn btn-primary">Search</button></div></form>';
        if (!$rows) echo '<div class="text-center text-muted py-5"><i class="bi bi-inbox fs-1"></i><p>No records yet.</p></div>';
        elseif (!empty($c['card_view'])) {
            echo '<div class="row g-3">';
            foreach ($rows as $r) {
                $status = $r['status'] ?? '';
                echo '<div class="col-md-6 col-xl-4"><article class="page-admin-card h-100"><div class="d-flex justify-content-between align-items-start gap-2"><span class="page-admin-icon"><i class="bi bi-file-earmark-richtext"></i></span><span class="badge text-bg-' . (in_array($status,['published','active'],true)?'success':'secondary') . '">' . e(ucfirst($status)) . '</span></div><h3>' . e($r[$c['label']] ?? 'Untitled') . '</h3><p class="text-muted small mb-3"><i class="bi bi-link-45deg"></i> ' . e($r['slug'] ?? '') . '</p><div class="d-flex gap-2 mt-auto"><a class="btn btn-sm btn-primary flex-fill" href="' . admin_url($self . '?edit=' . $r['id']) . '"><i class="bi bi-pencil me-1"></i> Edit page</a>' . (($c['no_delete'] ?? false) ? '' : confirm_delete_form($self, (int)$r['id'])) . '</div></article></div>';
            }
            echo '</div><div class="mt-3">' . pager($pg) . '</div>';
        }
        else {
            echo '<div class="table-responsive"><table class="table align-middle table-hover mb-0"><thead><tr>';
            foreach ($c['columns'] as $n => $lb) echo '<th>' . e($lb) . '</th>'; echo '<th class="text-end">Actions</th></tr></thead><tbody>';
            foreach ($rows as $r) { echo '<tr>';
                foreach ($c['columns'] as $n => $lb) { $f = $F[$n] ?? []; $type = $f['type'] ?? 'text'; $v = $r[$n] ?? '';
                    if ($type === 'image') echo '<td>' . ($v ? '<img src="' . img($v) . '" style="width:48px;height:48px;object-fit:cover;border-radius:50%" alt="Staff photo">' : '<span class="text-muted"><i class="bi bi-person-circle fs-3"></i></span>') . '</td>';
                    elseif ($type === 'checkbox') echo '<td>' . ($v ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-dash-circle text-muted"></i>') . '</td>';
                    elseif ($type === 'select') { $good = in_array($v, ['active', 'published', 'admin'], true) ? 'success' : (in_array($v, ['draft', 'inactive'], true) ? 'secondary' : 'primary'); echo '<td><span class="badge text-bg-' . $good . '">' . e($f['options'][$v] ?? $v) . '</span></td>'; }
                    else echo '<td>' . e(mb_strimwidth((string)$v, 0, 70, '…')) . '</td>'; }
                echo '<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="' . admin_url($self . '?edit=' . $r['id']) . '" title="Edit"><i class="bi bi-pencil"></i></a> ' . (($c['no_delete'] ?? false) ? '' : confirm_delete_form($self, (int)$r['id'])) . '</td></tr>'; }
            echo '</tbody></table></div><div class="mt-3">' . pager($pg) . '</div>';
        }
        echo '</div>';
    }
    admin_footer();
}
