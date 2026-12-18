<h1>PAYE / net pay calculator</h1>
<div class="card" style="max-width:520px"><form method="post"><?= csrf_field() ?>
<label>Monthly gross salary (KES)</label><input name="gross" inputmode="decimal" value="<?= e($_POST['gross'] ?? '') ?>" required>
<label>Monthly insurance premium (optional)</label><input name="insurance" inputmode="decimal" value="<?= e($_POST['insurance'] ?? '0') ?>">
<button>Calculate</button></form></div>
<?php if ($res): ?><div class="card" style="max-width:520px"><table>
<?php foreach (['gross' => 'Gross pay', 'nssf' => 'NSSF', 'shif' => 'SHIF', 'housing_levy' => 'Affordable Housing Levy', 'taxable_pay' => 'Taxable pay', 'gross_tax' => 'Tax before reliefs', 'personal_relief' => 'Personal relief', 'insurance_relief' => 'Insurance relief', 'paye' => 'PAYE', 'net_pay' => 'Net pay'] as $k => $l): ?>
<tr><td><?= e($l) ?></td><td class="n"><b><?= money($res[$k]) ?></b></td></tr><?php endforeach; ?></table></div><?php endif; ?>
