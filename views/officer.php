<h1>Revenue overview</h1>
<div class="stats">
<div class="stat"><b><?= (int)$stats['taxpayers'] ?></b><span>Registered taxpayers</span></div>
<div class="stat"><b><?= money($stats['collected']) ?></b><span>Total collected</span></div>
<div class="stat"><b><?= (int)$stats['overdue'] ?></b><span>Overdue unfiled returns</span></div>
<div class="stat"><b><?= (int)$stats['open_cases'] ?></b><span>Open cases</span></div></div>
<div class="card"><h2>Filed returns by tax type</h2><table><tr><th>Tax</th><th class="n">Returns</th><th class="n">Tax due</th></tr>
<?php foreach ($byType as $x): ?><tr><td><?= e($x['tax_type']) ?></td><td class="n"><?= (int)$x['n'] ?></td><td class="n"><?= money($x['due']) ?></td></tr><?php endforeach; ?></table></div>
<div class="card"><h2>Overdue (not filed)</h2><table><tr><th>Taxpayer</th><th>PIN</th><th>Return</th><th>Due</th></tr>
<?php foreach ($late as $x): ?><tr><td><a href="index.php?r=taxpayer&id=<?= (int)$x['taxpayer_id'] ?>"><?= e($x['name']) ?></a></td><td><?= e($x['kra_pin']) ?></td><td><?= e($x['tax_type'] . ' ' . $x['period']) ?></td><td><?= e($x['due_date']) ?></td></tr><?php endforeach; ?></table></div>
