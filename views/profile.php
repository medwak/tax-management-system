<div class="card" style="max-width:560px">
<h1>Taxpayer profile</h1>
<form method="post"><?= csrf_field() ?>
<label>Name</label><input name="name" value="<?= e($t['name'] ?? user()['name']) ?>" required>
<label>KRA PIN</label><input name="kra_pin" value="<?= e($t['kra_pin'] ?? '') ?>" <?= $t ? 'readonly' : 'required' ?> placeholder="A123456789Z" pattern="[A-Za-z][0-9]{9}[A-Za-z]">
<?php if (!$t && user()['role'] === 'business'): ?>
<label>Business type</label><select name="type"><option value="company">Company</option><option value="sole_proprietor">Sole proprietor</option></select>
<?php endif; ?>
<label>County</label><input name="county" value="<?= e($t['county'] ?? '') ?>">
<label><input type="checkbox" name="vat_registered" <?= !empty($t['vat_registered']) ? 'checked' : '' ?>> VAT registered</label>
<label><input type="checkbox" name="turnover_tax" <?= !empty($t['turnover_tax']) ? 'checked' : '' ?>> Registered for Turnover Tax (annual turnover KES 1M - 25M)</label>
<button>Save profile</button></form></div>
