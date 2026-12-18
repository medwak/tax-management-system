<div class="card" style="max-width:420px;margin:40px auto">
<h1>Sign in</h1>
<form method="post"><?= csrf_field() ?>
<label>Email</label><input type="email" name="email" required autofocus>
<label>Password</label><input type="password" name="password" required>
<button>Sign in</button> <a class="btn sec" href="index.php?r=register">Create account</a>
</form></div>
