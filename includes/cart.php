<?php
/* =================== SHOPPING CART (database-backed; registered customers only) ===================
   Prices are ALWAYS re-read from the database - nothing price-related is trusted from the browser. */
function cart_user_id(): ?int { $u = current_user(); return ($u && $u['role'] === 'customer') ? (int)$u['id'] : null; }
function cart_id(bool $create = false): ?int {
    global $pdo; $uid = cart_user_id(); if (!$uid) return null;
    $s = $pdo->prepare('SELECT id FROM carts WHERE user_id=?'); $s->execute([$uid]); $id = $s->fetchColumn();
    if (!$id && $create) { $pdo->prepare('INSERT INTO carts (user_id) VALUES (?)')->execute([$uid]); $id = $pdo->lastInsertId(); }
    return $id ? (int)$id : null;
}
function cart_count(): int {
    global $pdo; $cid = cart_id(); if (!$cid) return 0;
    $s = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE cart_id=?'); $s->execute([$cid]); return (int)$s->fetchColumn();
}
/** Returns true or an error message. 'LOGIN_REQUIRED' means the visitor is not a logged-in customer. */
function cart_add(int $pid, ?int $vid, int $qty): string|true {
    global $pdo; if (!cart_user_id()) return 'LOGIN_REQUIRED';
    $qty = max(1, min(99, $qty));
    $st = $pdo->prepare("SELECT * FROM products WHERE id=? AND status='published'"); $st->execute([$pid]); $p = $st->fetch();
    if (!$p) return 'This product is no longer available.';
    if ($p['availability'] !== 'in_stock') return 'This item is not available to order online. Please request a quote.';
    $v = $pdo->prepare('SELECT * FROM product_variants WHERE product_id=? AND is_active=1'); $v->execute([$pid]); $variants = $v->fetchAll();
    if ($variants) {
        $found = null; foreach ($variants as $x) if ((int)$x['id'] === (int)$vid) $found = $x;
        if (!$found) return 'Please choose an option.';
        if ($found['price'] === null && effective_price($p) === null) return 'Price not available online. Please request a quote.';
    } else { $vid = 0; if (effective_price($p) === null) return 'Price not available online. Please request a quote.'; }
    $cid = cart_id(true);
    $pdo->prepare('INSERT INTO cart_items (cart_id,product_id,variant_id,quantity) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE quantity=LEAST(99, quantity+VALUES(quantity))')->execute([$cid, $pid, (int)$vid, $qty]);
    return true;
}
function cart_set_qty($key, int $qty): void {
    global $pdo; $cid = cart_id(); if (!$cid) return;
    if ($qty < 1) { cart_remove($key); return; }
    $pdo->prepare('UPDATE cart_items SET quantity=? WHERE id=? AND cart_id=?')->execute([min(99, $qty), (int)$key, $cid]);
}
function cart_remove($key): void { global $pdo; $cid = cart_id(); if ($cid) $pdo->prepare('DELETE FROM cart_items WHERE id=? AND cart_id=?')->execute([(int)$key, $cid]); }
function cart_clear(): void { global $pdo; $cid = cart_id(); if ($cid) { $pdo->prepare('DELETE FROM cart_items WHERE cart_id=?')->execute([$cid]); $pdo->prepare('UPDATE carts SET coupon_code=NULL WHERE id=?')->execute([$cid]); } }
function cart_coupon(): ?string { global $pdo; $cid = cart_id(); if (!$cid) return null; $s = $pdo->prepare('SELECT coupon_code FROM carts WHERE id=?'); $s->execute([$cid]); return $s->fetchColumn() ?: null; }
function cart_set_coupon(?string $code): void { global $pdo; $cid = cart_id(true); if ($cid) $pdo->prepare('UPDATE carts SET coupon_code=? WHERE id=?')->execute([$code, $cid]); }

/** Full cart with live DB prices. Rows that are no longer valid are removed automatically. */
function cart_items(): array {
    global $pdo; $cid = cart_id(); if (!$cid) return []; $rows = [];
    $all = $pdo->prepare('SELECT * FROM cart_items WHERE cart_id=? ORDER BY id'); $all->execute([$cid]);
    foreach ($all->fetchAll() as $c) {
        $st = $pdo->prepare("SELECT p.*, cat.name AS category_name FROM products p LEFT JOIN categories cat ON cat.id=p.category_id WHERE p.id=? AND p.status='published' AND p.availability='in_stock'");
        $st->execute([$c['product_id']]); $p = $st->fetch();
        if (!$p) { cart_remove($c['id']); continue; }
        $vname = null; $unit = effective_price($p);
        if ((int)$c['variant_id'] > 0) {
            $v = $pdo->prepare('SELECT * FROM product_variants WHERE id=? AND product_id=? AND is_active=1'); $v->execute([$c['variant_id'], $p['id']]); $v = $v->fetch();
            if (!$v) { cart_remove($c['id']); continue; }
            $vname = $v['variant_name']; if ($v['price'] !== null) $unit = (float)$v['price'];
        }
        if ($unit === null) { cart_remove($c['id']); continue; }
        $rows[] = ['key' => (string)$c['id'], 'product_id' => (int)$p['id'], 'category_id' => (int)$p['category_id'], 'name' => $p['name'], 'slug' => $p['slug'], 'variant' => $vname,
                   'unit' => $unit, 'qty' => (int)$c['quantity'], 'line' => round($unit * $c['quantity'], 2), 'image' => product_cover((int)$p['id'])];
    }
    return $rows;
}
function cart_subtotal(array $items): float { return round(array_sum(array_column($items, 'line')), 2); }

/** Validate a coupon against the cart. Returns ['ok'=>bool,'msg'=>string,'discount'=>float,'offer'=>?array] */
function coupon_check(string $code, array $items, float $subtotal): array {
    global $pdo; $code = strtoupper(trim($code));
    $fail = fn($m) => ['ok' => false, 'msg' => $m, 'discount' => 0.0, 'offer' => null];
    if ($code === '') return $fail('Enter a coupon code.');
    $st = $pdo->prepare('SELECT * FROM offers WHERE coupon_code=?'); $st->execute([$code]); $o = $st->fetch();
    if (!$o || $o['status'] !== 'active') return $fail('This coupon code is not valid.');
    if ($o['starts_at'] && strtotime($o['starts_at']) > time()) return $fail('This offer has not started yet.');
    if ($o['expires_at'] && strtotime($o['expires_at']) < time()) return $fail('This coupon has expired.');
    if ($o['usage_limit'] !== null && (int)$o['usage_count'] >= (int)$o['usage_limit']) return $fail('This coupon has reached its usage limit.');
    if ($subtotal < (float)$o['minimum_spend']) return $fail('Minimum spend of ' . money($o['minimum_spend']) . ' required for this coupon.');
    $pids = $pdo->prepare('SELECT product_id FROM offer_products WHERE offer_id=?'); $pids->execute([$o['id']]); $pids = array_map('intval', $pids->fetchAll(PDO::FETCH_COLUMN));
    $cids = $pdo->prepare('SELECT category_id FROM offer_categories WHERE offer_id=?'); $cids->execute([$o['id']]); $cids = array_map('intval', $cids->fetchAll(PDO::FETCH_COLUMN));
    $eligible = 0.0;
    foreach ($items as $it) { if ((!$pids && !$cids) || in_array($it['product_id'], $pids, true) || in_array($it['category_id'], $cids, true)) $eligible += $it['line']; }
    if ($eligible <= 0) return $fail('This coupon does not apply to the items in your cart.');
    $d = $o['discount_type'] === 'percentage' ? $eligible * (float)$o['discount_value'] / 100 : min((float)$o['discount_value'], $eligible);
    return ['ok' => true, 'msg' => 'Coupon applied: ' . $o['title'], 'discount' => round(min($d, $subtotal), 2), 'offer' => $o];
}
function cart_totals(): array {
    $items = cart_items(); $sub = cart_subtotal($items); $disc = 0.0; $offer = null; $msg = null;
    if ($code = cart_coupon()) {
        $r = coupon_check($code, $items, $sub);
        if ($r['ok']) { $disc = $r['discount']; $offer = $r['offer']; } else { $msg = $r['msg']; cart_set_coupon(null); }
    }
    $after = $sub - $disc; $tax = round($after * (float)setting('tax_percent', '0') / 100, 2);
    return ['items' => $items, 'subtotal' => $sub, 'discount' => $disc, 'offer' => $offer, 'coupon_msg' => $msg, 'tax' => $tax, 'after' => $after];
}
function delivery_fee_for(float $after, string $method): float {
    if ($method !== 'delivery') return 0.0;
    $fee = (float)setting('delivery_fee', '0'); $free = (float)setting('free_delivery_above', '0');
    return ($free > 0 && $after >= $free) ? 0.0 : $fee;
}
function new_order_number(): string { return 'ARK-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }
