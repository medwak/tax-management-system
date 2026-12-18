<div class="card" style="max-width:460px;margin:40px auto">
<h1>Create account</h1>
<form method="post"><?= csrf_field() ?>
<label>I am registering as</label>
<select name="role"><option value="individual">An individual taxpayer</option><option value="business">A business / accountant</option></select>
<label>Full or business name</label><input name="name" required>
<label>Email</label><input type="email" name="email" required>
<label>Password (min 8 characters)</label><input type="password" name="password" minlength="8" required>
<button>Register</button> <a class="btn sec" href="index.php?r=login">I have an account</a>
</form>
<p class="m">Tax officer and admin accounts are created by an administrator (see README).</p></div>
