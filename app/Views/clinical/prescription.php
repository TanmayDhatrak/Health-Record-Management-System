<div class="page-head"><h1><?= e($title) ?></h1><div class="actions">
    <a class="btn" href="<?= e(can("patients.view") ? url("patients.show", ["id" => $patient["id"], "tab" => "prescriptions"]) : url("prescriptions")) ?>">Back to patient</a>
    <button class="btn" type="button" data-print>Print</button>
    <?php if ($prescription['status'] === 'pending' && !$patient['archived_at']): ?>
        <?php if (can('prescriptions.write')): ?><?= post_button('prescriptions.cancel', ['id' => $prescription['id']], 'Cancel prescription', 'btn btn-danger', 'Cancel this prescription?') ?><?php endif ?>
        <?php if (can('prescriptions.dispense')): ?><?= post_button('prescriptions.dispense', ['id' => $prescription['id']], 'Dispense', 'btn btn-primary', 'Dispense these medicines and take them from stock?') ?><?php endif ?>
    <?php endif ?>
</div></div>
<?= App\Core\View::render('partials/patient_bar', ['patient' => $patient], null) ?>
<article class="card">
    <h2><?= e($prescription['diagnosis']) ?> <?= badge($prescription['status']) ?></h2>
    <p class="muted">Prescribed <?= e(fmt_datetime($prescription['created_at'])) ?> by <?= e($prescription['prescriber']) ?><?= $prescription['dispensed_at'] ? ' · dispensed ' . e(fmt_datetime($prescription['dispensed_at'])) . ' by ' . e($prescription['dispenser']) : '' ?></p>
    <h3>Instructions</h3><p><?= multiline($prescription['instructions']) ?></p>
    <?php if ($items): ?>
    <h3>Medicines</h3>
    <div class="table-wrap"><table><thead><tr><th scope="col">Medicine</th><th scope="col">Dosage</th><th scope="col" class="num">Quantity</th><?php if ($prescription['status'] === 'pending'): ?><th scope="col" class="num">In stock</th><?php endif ?></tr></thead><tbody>
        <?php foreach ($items as $item): ?><tr><td><?= e($item['name']) ?></td><td><?= e($item['dosage']) ?></td><td class="num"><?= (int) $item['quantity'] ?></td><?php if ($prescription['status'] === 'pending'): ?><td class="num"><?= (int) $item['stock'] ?></td><?php endif ?></tr><?php endforeach ?>
    </tbody></table></div>
    <?php endif ?>
</article>
