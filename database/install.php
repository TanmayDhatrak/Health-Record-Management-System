<?php
declare(strict_types=1);

// Creates the database and tables. Refuses to touch a database that already has tables.
//   php database/install.php --demo                      demo data and demo accounts
//   php database/install.php --admin=you@example.com     empty system with one administrator

use App\Core\Config;
use App\Core\Db;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$stop = static function (string $message): never {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};

$options = getopt('', ['demo', 'admin:']);
$email = $options['admin'] ?? null;
if (isset($options['demo']) === isset($options['admin'])) {
    $stop('Use one of: --demo   or   --admin=you@example.com');
}
if ($email !== null && !(is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $stop('That email address is not valid.');
}

$db = Config::get('db');
if (!preg_match('/^[A-Za-z0-9_]+$/D', $db['name'])) {
    $stop('DB_NAME may only contain letters, numbers and underscores.');
}
try {
    $server = new PDO("mysql:host={$db['host']};port={$db['port']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    if (Db::all('SHOW TABLES')) {
        $stop("The database '{$db['name']}' already has tables. Nothing was changed. Use another DB_NAME, or empty it yourself first.");
    }

    foreach (isset($options['demo']) ? ['schema.sql', 'demo.sql'] : ['schema.sql'] as $file) {
        // Our own files: no statement contains a semicolon at a line end except the one that closes it.
        foreach (preg_split('/;\s*$/m', file_get_contents(__DIR__ . "/$file")) as $statement) {
            if (trim(preg_replace('/^--.*$/m', '', $statement)) !== '') {
                Db::pdo()->exec($statement);
            }
        }
    }
} catch (PDOException $e) {
    $stop('Database error: ' . $e->getMessage());
}

echo "Created the tables in '{$db['name']}'." . PHP_EOL;
if ($email !== null) {
    $password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'xy'), '=');
    Db::insert('users', [
        'staff_number' => 'ADMIN', 'first_name' => 'System', 'last_name' => 'Administrator', 'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'admin',
    ]);
    echo "Sign in as $email with the temporary password: $password" . PHP_EOL . 'You will be asked to change it.' . PHP_EOL;
} else {
    echo 'Demo data added. The demo accounts are listed in README.md.' . PHP_EOL;
}
