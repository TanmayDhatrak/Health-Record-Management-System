<div class="card patient-bar">
    <strong><?= e("{$patient['first_name']} {$patient['last_name']}") ?></strong>
    <span><?= e($patient['patient_number']) ?></span>
    <span><?= age($patient['date_of_birth']) ?> years</span>
    <?php if ($patient['blood_group']): ?><span>Blood group <?= e($patient['blood_group']) ?></span><?php endif ?>
    <?= badge($patient['status']) ?>
    <?php if ($patient['allergies']): ?><div class="alert alert-error allergy"><strong>Allergies:</strong> <?= multiline($patient['allergies']) ?></div><?php endif ?>
</div>
