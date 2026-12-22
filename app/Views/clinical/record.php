<div class="page-head"><h1><?= e($title) ?></h1><div class="actions">
    <a class="btn" href="<?= e(can("patients.view") ? url("patients.show", ["id" => $patient["id"], "tab" => "records"]) : url("records")) ?>">Back to patient</a>
    <button class="btn" type="button" data-print>Print</button>
    <?php if ($editable && !$patient['archived_at']): ?><a class="btn btn-primary" href="<?= e(url('records.edit', ['id' => $record['id']])) ?>">Edit</a><?php endif ?>
</div></div>
<?= App\Core\View::render('partials/patient_bar', ['patient' => $patient], null) ?>
<article class="card">
    <h2><?= e($record['diagnosis']) ?></h2>
    <p class="muted"><?= e(fmt_datetime($record['created_at'])) ?> · <?= e($record['author']) ?><?= $record['updated_at'] ? ' · edited ' . e(fmt_datetime($record['updated_at'])) : '' ?></p>
    <h3>Clinical notes</h3><p><?= multiline($record['notes']) ?></p>
    <?php if ($record['treatment']): ?><h3>Treatment</h3><p><?= multiline($record['treatment']) ?></p><?php endif ?>
</article>
