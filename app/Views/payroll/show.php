<div class="page-head"><h1><?= e($title) ?></h1><div class="actions"><button class="btn" type="button" data-print>Print</button></div></div>
<div class="card">
    <h2><?= e(App\Core\Config::get('name')) ?></h2>
    <dl>
        <?php foreach (['Staff member' => $payroll['name'], 'Staff number' => $payroll['staff_number'], 'Role' => label($payroll['role']), 'Department' => $payroll['department'] ?: '—', 'Month' => date('F Y', strtotime($payroll['period'] . '-01')), 'Salary' => money($payroll['salary'])] as $term => $value): ?><dt><?= e($term) ?></dt><dd><?= e($value) ?></dd><?php endforeach ?>
        <dt>Status</dt><dd><?= badge($payroll['status']) ?> <?= $payroll['paid_at'] ? e(fmt_date($payroll['paid_at'])) : '' ?></dd>
    </dl>
    <?php if ($payroll['description']): ?><p><?= multiline($payroll['description']) ?></p><?php endif ?>
</div>
