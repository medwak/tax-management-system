<h1>Taxpayers</h1>
<div class="card"><form method="get"><input type="hidden" name="r" value="taxpayers"><input name="s" placeholder="Search name or PIN" value="<?= e($_GET['s'] ?? '') ?>"><button>Search</button></form></div>
<div class="card"><table><tr><th>Name</th><th>PIN</th><th>Type</th><th>VAT</th><th>Status</th></tr>
<?php foreach ($rows as $x): ?><tr><td><a href="index.php?r=taxpayer&id=<?= (int)$x['id'] ?>"><?= e($x['name']) ?></a></td><td><?= e($x['kra_pin']) ?></td><td><?= e($x['type']) ?></td><td><?= $x['vat_registered'] ? 'Yes' : 'No' ?></td><td><?= e($x['status']) ?></td></tr><?php endforeach; ?></table></div>
