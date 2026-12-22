<div class="page-head"><h1>Temporary password</h1></div>
<div class="card">
    <p>Give these details to <?= e("{$person['first_name']} {$person['last_name']}") ?> in person. The password is shown only once, and they must change it when they sign in.</p>
    <dl><dt>Staff number</dt><dd><?= e($person['staff_number']) ?></dd><dt>Email</dt><dd><?= e($person['email']) ?></dd><dt>Password</dt><dd><code class="secret"><?= e($password) ?></code></dd></dl>
    <a class="btn btn-primary" href="<?= e(url('staff')) ?>">Done</a>
</div>
