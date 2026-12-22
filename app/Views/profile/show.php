<div class="page-head"><h1>My profile</h1><a class="btn" href="<?= e(url('profile.password')) ?>">Change password</a></div>
<div class="columns">
    <form class="card" method="post" action="<?= e(url('profile.save')) ?>">
        <?= csrf_field() ?>
        <h2>Details</h2>
        <div class="fields"><?= App\Core\View::render('partials/fields', compact('fields', 'values', 'errors'), null) ?></div>
        <div class="form-actions"><button class="btn btn-primary">Save</button></div>
    </form>
    <section class="card">
        <h2>Account</h2>
        <dl><dt>Staff number</dt><dd><?= e($user['staff_number']) ?></dd><dt>Role</dt><dd><?= e(label($user['role'])) ?></dd><dt>Department</dt><dd><?= e($user['department'] ?: '—') ?></dd></dl>
        <form method="post" enctype="multipart/form-data" action="<?= e(url('profile.photo')) ?>">
            <?= csrf_field() ?>
            <div class="field"><label for="photo">Photo</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required><p class="help">JPG, PNG or WebP, up to 2 MB.</p></div>
            <button class="btn">Upload photo</button>
        </form>
    </section>
</div>
