<h1><?= e(match ($status) { 403 => 'No access', 404 => 'Not found', 419 => 'Form expired', default => 'That did not work' }) ?></h1>
<p><?= e($message) ?></p>
<p><a class="btn btn-primary" href="index.php">Back to the dashboard</a></p>
