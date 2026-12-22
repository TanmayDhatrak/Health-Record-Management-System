<div class="page-head"><h1><?= e($title) ?></h1><div class="actions">
    <a class="btn" href="<?= e(can("patients.view") ? url("patients.show", ["id" => $patient["id"], "tab" => "labs"]) : url("labs")) ?>">Back to patient</a>
    <button class="btn" type="button" data-print>Print</button>
    <?php if (can('labs.result') && !$patient['archived_at']): ?><a class="btn btn-primary" href="<?= e(url('labs.result', ['id' => $test['id']])) ?>"><?= $test['results'] ? 'Amend results' : 'Enter results' ?></a><?php endif ?>
</div></div>
<?= App\Core\View::render('partials/patient_bar', ['patient' => $patient], null) ?>
<article class="card">
    <h2>Tests <?= badge($test['status']) ?></h2>
    <p class="muted">Requested <?= e(fmt_datetime($test['requested_at'])) ?> by <?= e($test['requester']) ?></p>
    <p><?= multiline($test['tests']) ?></p>
    <?php if ($test['results']): ?><h2>Results</h2><p class="muted"><?= e(fmt_datetime($test['completed_at'])) ?> by <?= e($test['completer']) ?></p><p><?= multiline($test['results']) ?></p><?php endif ?>
</article>
