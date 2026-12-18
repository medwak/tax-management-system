<h1><?= e($t['name']) ?> <span class="m">PIN <?= e($t['kra_pin']) ?></span></h1>
<div class="stats">
<div class="stat"><b><?= money($outstanding) ?></b><span>Outstanding tax to pay</span></div>
<div class="stat"><b><?= $overdue ?></b><span>Overdue unfiled returns</span></div>
<div class="stat"><b><?= e(ucfirst(str_replace('_', ' ', $t['type']))) ?></b><span>Taxpayer type (<?= e($t['status']) ?>)</span></div>
</div>
<div class="card"><h2>Recent returns</h2>
<table><tr><th>Type</th><th>Period</th><th>Due</th><th class="n">Tax</th><th>Status</th><th></th></tr>
<?php foreach ($returns as $x): ?>
<tr><td><?= e($x['tax_type']) ?></td><td><?= e($x['period']) ?></td><td><?= e($x['due_date']) ?></td><td class="n"><?= money($x['tax_due']) ?></td>
<td><span class="tag <?= e($x['status']) ?>"><?= e($x['status']) ?></span></td><td><a href="index.php?r=return&id=<?= (int)$x['id'] ?>">Open</a></td></tr>
<?php endforeach; if (!$returns): ?><tr><td colspan="6" class="m">No returns yet. <a href="index.php?r=returns">Prepare one</a>.</td></tr><?php endif; ?>
</table></div>
