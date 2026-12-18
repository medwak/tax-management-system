<h1>Payroll &amp; PAYE</h1>
<div class="card"><h2>Add employee</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_employee">
<div class="row"><div><label>Name</label><input name="name" required></div><div><label>KRA PIN</label><input name="kra_pin"></div>
<div><label>Monthly gross (KES)</label><input name="gross_salary" inputmode="decimal" required></div>
<div><label>Monthly insurance premium</label><input name="insurance_premium" inputmode="decimal" value="0"></div></div>
<button>Add</button></form></div>
<div class="card"><h2>Employees</h2><table><tr><th>Name</th><th>PIN</th><th class="n">Gross</th><th></th></tr>
<?php foreach ($employees as $x): ?><tr><td><?= e($x['name']) ?></td><td><?= e($x['kra_pin']) ?></td><td class="n"><?= money($x['gross_salary']) ?></td>
<td><form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="deactivate"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="sec" style="margin:0;padding:3px 8px">Remove</button></form></td></tr>
<?php endforeach; ?></table>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="run">
<div class="row"><div><label>Run payroll for month</label><input name="period" value="<?= date('Y-m') ?>" pattern="\d{4}-\d{2}"></div></div><button>Compute payroll</button></form></div>
<div class="card"><h2>Payroll history</h2><table><tr><th>Period</th><th>Employee</th><th class="n">Gross</th><th class="n">NSSF</th><th class="n">SHIF</th><th class="n">Housing</th><th class="n">PAYE</th><th class="n">Net</th></tr>
<?php foreach ($lines as $x): ?><tr><td><?= e($x['period']) ?></td><td><?= e($x['name']) ?></td><td class="n"><?= money($x['gross']) ?></td><td class="n"><?= money($x['nssf']) ?></td>
<td class="n"><?= money($x['shif']) ?></td><td class="n"><?= money($x['housing_levy']) ?></td><td class="n"><?= money($x['paye']) ?></td><td class="n"><?= money($x['net_pay']) ?></td></tr>
<?php endforeach; ?></table></div>
