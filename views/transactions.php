<h1>Ledger</h1>
<div class="card"><h2>Record transaction</h2>
<form method="post"><?= csrf_field() ?>
<div class="row">
<div><label>Type</label><select name="kind"><option value="sale">Sale (income)</option><option value="purchase">Purchase</option><option value="expense">Expense (no VAT)</option></select></div>
<div><label>Date</label><input type="date" name="txn_date" value="<?= date('Y-m-d') ?>" required></div>
<div><label>Net amount (excl. VAT)</label><input name="net_amount" inputmode="decimal" required></div>
<div><label>VAT treatment</label><select name="vat_rate"><option value="standard">Standard 16%</option><option value="zero">Zero-rated</option><option value="exempt">Exempt</option></select></div>
</div><div class="row">
<div><label>Reference / invoice no.</label><input name="reference"></div>
<div><label>Customer / supplier</label><input name="counterparty"></div>
<div><label>Description</label><input name="description"></div></div>
<?php if (!$t['vat_registered']): ?><p class="m">You are not VAT registered, so no VAT is calculated.</p><?php endif; ?>
<button>Add</button></form></div>
<div class="card"><table><tr><th>Date</th><th>Type</th><th>Ref</th><th>Party</th><th class="n">Net</th><th class="n">VAT</th><th></th></tr>
<?php foreach ($rows as $x): ?>
<tr><td><?= e($x['txn_date']) ?></td><td><?= e($x['kind']) ?></td><td><?= e($x['reference']) ?></td><td><?= e($x['counterparty']) ?></td>
<td class="n"><?= money($x['net_amount']) ?></td><td class="n"><?= money($x['vat_amount']) ?></td>
<td><form class="inline" method="post" action="index.php?r=txn_delete" onsubmit="return confirm('Delete?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="danger" style="margin:0;padding:3px 8px">x</button></form></td></tr>
<?php endforeach; ?></table></div>
