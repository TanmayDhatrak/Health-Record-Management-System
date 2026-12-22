<h1>Reset your password</h1>
<p class="muted">An administrator will check your request and give you a temporary password.</p>
<form method="post" action="<?= e(url('forgot.submit')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="login">Email or staff number</label><input id="login" name="login" autocomplete="username" required autofocus></div>
    <button class="btn btn-primary btn-block">Send request</button>
</form>
<p class="muted"><a href="<?= e(url('login')) ?>">Back to sign in</a></p>
