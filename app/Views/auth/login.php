<h1>Sign in</h1>
<?php foreach (App\Core\Session::takeFlash() as [$type, $message]): ?>
    <div class="alert alert-<?= e($type) ?>" role="status"><?= e($message) ?></div>
<?php endforeach ?>
<?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" action="<?= e(url('login.submit')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="login">Email or staff number</label><input id="login" name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus></div>
    <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-primary btn-block">Sign in</button>
</form>
<p class="muted"><a href="<?= e(url('forgot')) ?>">Forgot your password?</a></p>
