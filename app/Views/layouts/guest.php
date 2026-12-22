<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(App\Core\Config::get('name')) ?></title>
    <link rel="icon" href="assets/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="guest">
    <main class="guest-card">
        <div class="brand"><img src="assets/logo.svg" alt="" width="36" height="36"><span><?= e(App\Core\Config::get('name')) ?></span></div>
        <?= $content ?>
    </main>
</body>
</html>
