<h1>Tax returns</h1>
<div class="card"><h2>Prepare a return</h2>
<form method="post"><?= csrf_field() ?><div class="row">
<div><label>Tax type</label><select name="tax_type"><?php foreach (Returns::allowedTypes($t) as $ty): ?><option><?= e($ty) ?></option><?php endforeach; ?></select></div>
<div><label>Period (YYYY-MM monthly, YYYY annual)</label><input name="period" value="<?= date('Y-m', strtotime('first day of last month')) ?>" required></div></div>
<button>Prepare from my records</button></form></div>
<div class="card"><table><tr><th>Type</th><th>Period</th><th>Due</th><th class="n">Tax</th><th class="n">Penalty+interest</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $x): ?><tr><td><?= e($x['tax_type']) ?></td><td><?= e($x['period']) ?></td><td><?= e($x['due_date']) ?></td>
<td class="n"><?= money($x['tax_due']) ?></td><td class="n"><?= money((float)$x['penalty'] + (float)$x['interest']) ?></td>
<td><span class="tag <?= e($x['status']) ?>"><?= e($x['status']) ?></span></td><td><a href="index.php?r=return&id=<?= (int)$x['id'] ?>">Open</a></td></tr>
<?php endforeach; ?></table></div>
