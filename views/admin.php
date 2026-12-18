<h1>Administration</h1>
<div class="card"><h2>Tax parameters (effective-dated)</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="param"><div class="row">
<div><label>Key</label><input name="key" placeholder="nssf" required></div><div><label>Effective from</label><input type="date" name="effective_from" required></div></div>
<label>Value (JSON)</label><textarea name="value" rows="2" placeholder='{"rate":0.06,"lower_limit":9000,"upper_limit":108000}' required></textarea>
<label>Note</label><input name="note"><button>Save parameter</button></form>
<table style="margin-top:14px"><tr><th>Key</th><th>From</th><th>Value</th></tr>
<?php foreach ($params as $p): ?><tr><td><?= e($p['key']) ?></td><td><?= e($p['effective_from']) ?></td><td><code style="font-size:12px;word-break:break-all"><?= e($p['value']) ?></code></td></tr><?php endforeach; ?></table></div>
<div class="card"><h2>Users</h2><table><tr><th>Name</th><th>Email</th><th>Role</th></tr>
<?php foreach ($users as $x): ?><tr><td><?= e($x['name']) ?></td><td><?= e($x['email']) ?></td><td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
<select name="role" onchange="this.form.submit()" style="width:auto"><?php foreach (['individual', 'business', 'officer', 'admin'] as $r): ?><option <?= $r === $x['role'] ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select></form></td></tr><?php endforeach; ?></table></div>
<div class="card"><h2>Audit log</h2><table><?php foreach ($log as $l): ?><tr><td class="m"><?= e($l['at']) ?></td><td><?= e($l['email']) ?></td><td><?= e($l['action']) ?></td><td><?= e($l['entity'] . ' ' . $l['entity_id'] . ' ' . $l['detail']) ?></td></tr><?php endforeach; ?></table></div>
