<?php
use App\Core\Auth;
use App\Core\Config;
use App\Core\Session;

$user = Auth::user();
$menu = [
    '' => [['dashboard', 'Dashboard', true]],
    'Patients' => [
        ['patients', 'Patients', can('patients.view')],
        ['transfers', 'Transfers', can('patients.view')],
        ['records', 'Medical records', can('records.view')],
        ['prescriptions', 'Prescriptions', can('prescriptions.view')],
        ['labs', 'Laboratory', can('labs.view')],
        ['surgeries', 'Surgery', can('surgeries.view')],
    ],
    'Stock' => [
        ['medicines', 'Medicines', can('pharmacy.view')],
        ['categories', 'Categories', can('pharmacy.view')],
        ['equipment', 'Equipment', can('equipment.view')],
        ['vendors', 'Vendors', can('vendors.view')],
    ],
    'Finance' => [
        ['accounts', 'Accounts', can('accounts.view')],
        ['payroll', 'Payroll', can('payroll.manage')],
        ['payslips', 'My payslips', true],
    ],
    'Administration' => [
        ['staff', 'Staff', can('staff.view')],
        ['vitals.staff', 'Staff vitals', can('staff.view')],
        ['departments', 'Departments', can('departments.view')],
        ['staff.requests', 'Password requests', can('staff.manage')],
        ['audit', 'Audit log', can('audit.view')],
    ],
];
// Highlight the longest menu route that the current route starts with.
$route = is_string($_GET['r'] ?? null) ? $_GET['r'] : 'dashboard';
$current = '';
foreach ($menu as $items) {
    foreach ($items as [$name]) {
        if (($route === $name || str_starts_with($route, "$name.")) && strlen($name) > strlen($current)) {
            $current = $name;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(Config::get('name')) ?></title>
    <link rel="icon" href="assets/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/app.css">
    <script src="assets/app.js" defer></script>
</head>
<body>
    <a class="skip" href="#main">Skip to content</a>
    <header class="topbar">
        <button class="btn menu-button" type="button" data-menu aria-expanded="false" aria-controls="sidebar">Menu</button>
        <a class="brand" href="<?= e(url('dashboard')) ?>"><img src="assets/logo.svg" alt="" width="28" height="28"><span><?= e(Config::get('name')) ?></span></a>
        <div class="account">
            <a class="account-link" href="<?= e(url('profile')) ?>">
                <?php if ($user['photo']): ?><img class="avatar" src="<?= e(url('avatar', ['v' => substr($user['photo'], 0, 8)])) ?>" alt="">
                <?php else: ?><span class="avatar" aria-hidden="true"><?= e(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1)) ?></span><?php endif ?>
                <span class="account-name"><?= e("{$user['first_name']} {$user['last_name']}") ?><small><?= e(label($user['role'])) ?></small></span>
            </a>
            <?= post_button('logout', [], 'Sign out') ?>
        </div>
    </header>
    <nav class="sidebar" id="sidebar" aria-label="Main">
        <?php foreach ($menu as $group => $items): $items = array_filter($items, static fn($i) => $i[2]); if (!$items) { continue; } ?>
            <?php if ($group !== ''): ?><h2><?= e($group) ?></h2><?php endif ?>
            <ul>
                <?php foreach ($items as [$name, $text]): ?>
                    <li><a href="<?= e(url($name)) ?>"<?= $name === $current ? ' aria-current="page"' : '' ?>><?= e($text) ?></a></li>
                <?php endforeach ?>
            </ul>
        <?php endforeach ?>
    </nav>
    <main id="main">
        <?php foreach (Session::takeFlash() as [$type, $message]): ?>
            <div class="alert alert-<?= e($type) ?>" role="status"><?= e($message) ?></div>
        <?php endforeach ?>
        <?= $content ?>
    </main>
</body>
</html>
