<?php $cu = user(); ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tax Management System</title>
<style>
:root{--g:#0b6b3a;--bg:#f5f7f6;--b:#d9e0dc;--t:#1c2521;--m:#5d6b64;--r:#b3261e;--w:#9a6700}
*{box-sizing:border-box}body{margin:0;font:15px/1.5 system-ui,sans-serif;background:var(--bg);color:var(--t)}
header{background:var(--g);color:#fff;padding:0 20px;display:flex;align-items:center;gap:20px;flex-wrap:wrap}
header a{color:#fff;text-decoration:none;padding:14px 0;opacity:.9}header a:hover{opacity:1;text-decoration:underline}
header .brand{font-weight:700;font-size:17px;margin-right:10px}header .sp{flex:1}
main{max-width:1050px;margin:24px auto;padding:0 16px}
.card{background:#fff;border:1px solid var(--b);border-radius:10px;padding:18px;margin-bottom:18px}
h1{font-size:22px;margin:0 0 14px}h2{font-size:17px;margin:0 0 10px}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--b);vertical-align:top}
th{font-size:12px;text-transform:uppercase;color:var(--m);letter-spacing:.04em}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums}
label{display:block;font-weight:600;margin:10px 0 4px}input,select,textarea{width:100%;padding:9px;border:1px solid var(--b);border-radius:6px;font:inherit;background:#fff}
input[type=checkbox]{width:auto}.row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
button,.btn{background:var(--g);color:#fff;border:0;border-radius:6px;padding:9px 16px;font:inherit;cursor:pointer;text-decoration:none;display:inline-block;margin-top:10px}
button.sec,.btn.sec{background:#fff;color:var(--g);border:1px solid var(--g)}button.danger{background:var(--r)}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:18px}
.stat{background:#fff;border:1px solid var(--b);border-radius:10px;padding:14px}.stat b{display:block;font-size:22px}.stat span{color:var(--m);font-size:13px}
.flash{padding:10px 14px;border-radius:6px;margin-bottom:12px}.flash.ok{background:#e3f3ea;color:#0b5a31}.flash.err{background:#fbe5e3;color:var(--r)}.flash.warn{background:#fff3d6;color:var(--w)}
.tag{display:inline-block;padding:2px 8px;border-radius:99px;font-size:12px;background:#eef2f0}.tag.paid{background:#e3f3ea;color:#0b5a31}.tag.draft{background:#fff3d6;color:var(--w)}.tag.filed,.tag.assessed{background:#e3ecf8;color:#1b4a8a}
.m{color:var(--m);font-size:13px}form.inline{display:inline}
</style></head><body>
<header>
  <span class="brand">Tax Management System</span>
  <?php if ($cu): ?>
    <?php if (is_staff($cu)): ?>
      <a href="index.php?r=officer">Overview</a><a href="index.php?r=taxpayers">Taxpayers</a><a href="index.php?r=cases">Cases</a>
      <?php if ($cu['role'] === 'admin'): ?><a href="index.php?r=admin">Admin</a><?php endif; ?>
    <?php else: ?>
      <a href="index.php?r=dashboard">Dashboard</a><a href="index.php?r=transactions">Ledger</a>
      <?php if ($cu['role'] === 'business'): ?><a href="index.php?r=payroll">Payroll</a><?php endif; ?>
      <a href="index.php?r=returns">Returns</a><a href="index.php?r=profile">Profile</a>
    <?php endif; ?>
    <a href="index.php?r=calculator">PAYE calculator</a>
    <span class="sp"></span><span class="m" style="color:#d6eadd"><?= e($cu['name']) ?> (<?= e($cu['role']) ?>)</span>
    <a href="index.php?r=logout">Sign out</a>
  <?php endif; ?>
</header>
<main>
<?php foreach ($flashes as [$type, $msg]): ?><div class="flash <?= e($type) ?>"><?= e($msg) ?></div><?php endforeach; ?>
<?php require $viewFile; ?>
<p class="m">Figures are estimates based on configurable rates. Verify against current Kenya Finance Act / KRA guidance before filing with KRA (iTax).</p>
</main></body></html>
