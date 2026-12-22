<?php
$id = ['id' => $patient['id']];
$new = ['patient' => $patient['id']];
$open = !$patient['archived_at'];
$add = ['records' => ['records.write', 'records.create', 'Add record'], 'prescriptions' => ['prescriptions.write', 'prescriptions.create', 'Write prescription'],
    'vitals' => ['vitals.write', 'vitals.create', 'Record vitals'], 'labs' => ['labs.request', 'labs.create', 'Request test'], 'surgeries' => ['surgeries.manage', 'surgeries.create', 'Schedule surgery']];
?>
<div class="page-head">
    <h1><?= e($title) ?></h1>
    <div class="actions">
        <button class="btn" type="button" data-print>Print</button>
        <?php if ($open && can('patients.manage')): ?>
            <a class="btn" href="<?= e(url('patients.edit', $id)) ?>">Edit</a>
            <?php if ($patient['status'] === 'active'): ?>
                <a class="btn" href="<?= e(url('transfers.create', $new)) ?>">Transfer</a>
                <a class="btn" href="<?= e(url('patients.discharge', $id)) ?>">Discharge</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= e(url('patients.readmit', $id)) ?>">New visit</a>
            <?php endif ?>
        <?php endif ?>
        <?php if (can('patients.archive') && $patient['status'] !== 'active'): ?>
            <?= $open ? post_button('patients.archive', $id, 'Archive', 'btn btn-danger', 'Archive this patient? They disappear from the lists, and the history is kept.') : post_button('patients.restore', $id, 'Restore', 'btn btn-primary') ?>
        <?php endif ?>
    </div>
</div>
<?php if (!$open): ?><div class="alert alert-error">This patient was archived on <?= e(fmt_date($patient['archived_at'])) ?>. The file is read-only.</div><?php endif ?>
<?= App\Core\View::render('partials/patient_bar', ['patient' => $patient], null) ?>
<nav class="tabs" aria-label="Patient file">
    <?php foreach ($tabs as $key => $text): ?><a href="<?= e(url('patients.show', $id + ['tab' => $key])) ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= e($text) ?></a><?php endforeach ?>
</nav>
<?php if ($open && isset($add[$tab]) && can($add[$tab][0])): ?><p><a class="btn btn-primary" href="<?= e(url($add[$tab][1], $new)) ?>"><?= e($add[$tab][2]) ?></a></p><?php endif ?>

<?php if ($tab === 'overview'): ?>
    <div class="columns">
        <section class="card">
            <h2>Details</h2>
            <dl>
                <?php foreach ([
                    'Date of birth' => fmt_date($patient['date_of_birth']), 'Gender' => label($patient['gender']), 'Phone' => $patient['phone'], 'Address' => $patient['address'],
                    'Type' => label($patient['patient_type']), 'Ailment' => $patient['ailment'],
                    'Emergency contact' => trim("{$patient['emergency_name']} {$patient['emergency_phone']}"), 'Registered' => fmt_date($patient['created_at']),
                ] as $term => $value): ?><dt><?= e($term) ?></dt><dd><?= e($value ?: '—') ?></dd><?php endforeach ?>
            </dl>
        </section>
        <section class="card">
            <h2>Visits</h2>
            <ul class="plain">
                <?php foreach ($rows as $visit): ?>
                    <li><strong><?= e($visit['reason']) ?></strong> <?= badge($visit['outcome'] ?? 'active') ?><br>
                        <span class="muted"><?= e(label($visit['visit_type'])) ?>, <?= e(fmt_date($visit['started_at'])) ?><?= $visit['ended_at'] ? ' to ' . e(fmt_date($visit['ended_at'])) : '' ?></span>
                        <?php if ($visit['notes']): ?><p><?= multiline($visit['notes']) ?></p><?php endif ?></li>
                <?php endforeach ?>
            </ul>
            <?php if ($transfers): ?><h2>Transfers</h2><ul class="plain">
                <?php foreach ($transfers as $t): ?><li><?= e($t['hospital']) ?> <span class="muted"><?= e(fmt_date($t['transfer_date'])) ?></span> <?= badge($t['status']) ?></li><?php endforeach ?>
            </ul><?php endif ?>
        </section>
    </div>
<?php elseif (!$rows): ?>
    <div class="card empty">Nothing recorded yet.</div>
<?php elseif ($tab === 'vitals'): ?>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">Recorded</th><th scope="col" class="num">Temperature</th><th scope="col" class="num">Pulse</th><th scope="col" class="num">Resp. rate</th><th scope="col" class="num">Blood pressure</th><th scope="col">By</th></tr></thead>
        <tbody><?php foreach ($rows as $v): ?>
            <tr><td><?= e(fmt_datetime($v['recorded_at'])) ?></td><td class="num"><?= e($v['temperature']) ?> °C</td><td class="num"><?= e($v['pulse']) ?> bpm</td><td class="num"><?= e($v['respiratory_rate']) ?> /min</td><td class="num"><?= e("{$v['systolic']}/{$v['diastolic']}") ?> mmHg</td><td><?= e($v['person']) ?></td></tr>
        <?php endforeach ?></tbody>
    </table></div>
<?php else: ?>
    <?php foreach ($rows as $row): ?>
        <article class="card">
        <?php if ($tab === 'records'): ?>
            <h2><a href="<?= e(url('records.show', ['id' => $row['id']])) ?>"><?= e($row['diagnosis']) ?></a></h2>
            <p class="muted"><?= e($row['record_number']) ?> · <?= e(fmt_datetime($row['created_at'])) ?> · <?= e($row['person']) ?></p>
            <p><?= multiline($row['notes']) ?></p>
            <?php if ($row['treatment']): ?><h3>Treatment</h3><p><?= multiline($row['treatment']) ?></p><?php endif ?>
        <?php elseif ($tab === 'prescriptions'): ?>
            <h2><a href="<?= e(url('prescriptions.show', ['id' => $row['id']])) ?>"><?= e($row['diagnosis']) ?></a> <?= badge($row['status']) ?></h2>
            <p class="muted"><?= e($row['prescription_number']) ?> · <?= e(fmt_datetime($row['created_at'])) ?> · <?= e($row['person']) ?></p>
            <p><?= multiline($row['instructions']) ?></p>
        <?php elseif ($tab === 'labs'): ?>
            <h2><a href="<?= e(url('labs.show', ['id' => $row['id']])) ?>"><?= e($row['lab_number']) ?></a> <?= badge($row['status']) ?></h2>
            <p class="muted">Requested <?= e(fmt_datetime($row['requested_at'])) ?> by <?= e($row['person']) ?></p>
            <h3>Tests</h3><p><?= multiline($row['tests']) ?></p>
            <?php if ($row['results']): ?><h3>Results</h3><p><?= multiline($row['results']) ?></p><?php endif ?>
        <?php else: ?>
            <h2><?= e($row['procedure_name']) ?> <?= badge($row['status']) ?></h2>
            <p class="muted"><?= e($row['surgery_number']) ?> · <?= e(fmt_datetime($row['scheduled_at'])) ?> · Surgeon: <?= e($row['person']) ?></p>
            <?php if ($row['notes']): ?><p><?= multiline($row['notes']) ?></p><?php endif ?>
            <?php if ($open && can('surgeries.manage')): ?><p><a class="btn btn-small" href="<?= e(url('surgeries.edit', ['id' => $row['id']])) ?>">Update</a></p><?php endif ?>
        <?php endif ?>
        </article>
    <?php endforeach ?>
<?php endif ?>
