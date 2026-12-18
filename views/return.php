<?php $total = Returns::totalDue($ret); $balance = $total - $paid; $staff = is_staff(user()); ?>
<h1><?= e($ret['tax_type']) ?> return - <?= e($ret['period']) ?> <span class="tag <?= e($ret['status']) ?>"><?= e($ret['status']) ?></span></h1>
<p class="m"><?= e($t['name']) ?> / PIN <?= e($t['kra_pin']) ?> / due <?= e($ret['due_date']) ?><?= $ret['receipt_no'] ? ' / receipt ' . e($ret['receipt_no']) : '' ?></p>
<div class="stats">
<div class="stat"><b><?= money($ret['base_amount']) ?></b><span>Tax base</span></div>
<div class="stat"><b><?= money($ret['tax_due']) ?></b><span>Tax due</span></div>
<div class="stat"><b><?= money((float)$ret['penalty'] + (float)$ret['interest']) ?></b><span>Penalty + interest</span></div>
<div class="stat"><b><?= money($balance) ?></b><span>Balance (paid <?= money($paid) ?>)</span></div></div>
<div class="card"><h2>Workings</h2><table>
<?php foreach (json_decode($ret['details'], true) ?: [] as $k => $v): ?><tr><td><?= e(ucwords(str_replace('_', ' ', $k))) ?></td><td class="n"><?= is_numeric($v) ? e(number_format((float)$v, 2)) : e($v) ?></td></tr><?php endforeach; ?></table></div>
<?php if (!$staff): ?>
<?php if ($ret['status'] === 'draft'): ?>
<div class="card"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="refresh"><button class="sec">Refresh from records</button></form>
<form method="post" class="inline" onsubmit="return confirm('File this return? It cannot be edited afterwards.')"><?= csrf_field() ?><input type="hidden" name="action" value="file"><button>File return</button></form></div>
<?php elseif ($balance > 0.004): ?>
<div class="card"><h2>Make payment</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pay"><div class="row">
<div><label>Amount</label><input name="amount" value="<?= e(number_format($balance, 2, '.', '')) ?>"></div>
<div><label>Method</label><select name="method"><option value="mpesa">M-Pesa</option><option value="bank">Bank</option><option value="card">Card</option><option value="cash">Cash</option></select></div>
<div><label>Reference (e.g. M-Pesa code)</label><input name="reference" required></div></div><button>Record payment</button></form></div>
<?php endif; endif; ?>
<?php if ($payments): ?><div class="card"><h2>Payments</h2><table><?php foreach ($payments as $p): ?><tr><td><?= e($p['paid_at']) ?></td><td><?= e($p['method']) ?></td><td><?= e($p['reference']) ?></td><td class="n"><?= money($p['amount']) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>
