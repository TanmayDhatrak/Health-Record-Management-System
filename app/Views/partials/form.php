<div class="page-head"><h1><?= e($title) ?></h1></div>
<?php if (!empty($patient)) { echo App\Core\View::render('partials/patient_bar', ['patient' => $patient], null); } ?>
<?php if ($intro): ?><div class="card"><?= multiline($intro) ?></div><?php endif ?>
<form class="card" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <?php if ($errors): ?><div class="alert alert-error" role="alert">Please correct the marked fields.</div><?php endif ?>
    <div class="fields"><?= App\Core\View::render('partials/fields', compact('fields', 'values', 'errors'), null) ?></div>
    <?= $after ?>
    <div class="form-actions"><button class="btn btn-primary"><?= e($submit) ?></button><a class="btn" href="<?= e($back) ?>">Cancel</a></div>
</form>
<?php if ($below): ?><div class="card"><h2>Account access</h2><?= $below ?></div><?php endif ?>
