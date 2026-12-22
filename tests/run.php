<?php
declare(strict_types=1);

// End-to-end tests: php tests/run.php
// The two parts run side by side. Each has its own web server and its own database
// (hrms_autotest_access, hrms_autotest_work), recreated on every run. Your data is never used.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
const PARTS = ['access' => 8097, 'work' => 8098];
$part = $argv[1] ?? null;
if ($part === null) {
    $running = array_map(static fn($p) => proc_open([PHP_BINARY, __FILE__, $p], [1 => STDOUT, 2 => STDERR], $pipes), array_keys(PARTS));
    $codes = array_map('proc_close', $running);
    exit(max($codes) === 0 ? 0 : 1);
}
if (!isset(PARTS[$part])) {
    exit("Unknown part. Use: access or work\n");
}
define('TEST_DB', "hrms_autotest_$part");
const DEMO_PASSWORD = 'Password@123'; // demo accounts only, see database/demo.sql
$root = dirname(__DIR__);
putenv('DB_NAME=' . TEST_DB);
putenv('APP_DEBUG=false');
require $root . '/app/bootstrap.php';

use App\Core\Config;
use App\Core\Db;

$c = Config::get('db');
(new PDO("mysql:host={$c['host']};port={$c['port']}", $c['user'], $c['pass']))->exec('DROP DATABASE IF EXISTS ' . TEST_DB);
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$root/database/install.php") . ' --demo', $out, $code);
if ($code !== 0) {
    exit("Install failed\n");
}

$port = PARTS[$part];
$log = "$root/storage/logs/test-$part.log";
$sessions = sys_get_temp_dir() . "/hrms-test-$part";
is_dir($sessions) || mkdir($sessions);
$server = proc_open([PHP_BINARY, '-d', "session.save_path=$sessions", '-S', "127.0.0.1:$port", '-t', "$root/public"], [['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], ['file', $log, 'w'], ['file', $log, 'a']], $pipes);
register_shutdown_function(static function () use ($server, $sessions): void {
    proc_terminate($server);
    proc_close($server);
    array_map('unlink', glob("$sessions/sess_*"));
    @rmdir($sessions);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port, $no, $err, 0.2); $i++) {
    usleep(100000);
}

final class Browser
{
    public int $status = 0;
    public string $body = '';
    public string $location = '';
    private CurlHandle $curl;

    public function __construct()
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    }

    public function get(string $route, array $query = []): self
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($route, $query);
    }

    /** Posts with a valid token unless told otherwise. */
    public function post(string $route, array $data = [], array $query = [], bool $token = true): self
    {
        if ($token) {
            $data['_token'] = $this->token();
        }
        $files = array_filter($data, static fn($v) => $v instanceof CURLFile);
        curl_setopt($this->curl, CURLOPT_POST, true);
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, $files ? $data : http_build_query($data));
        return $this->send($route, $query);
    }

    public function login(string $login, string $password = DEMO_PASSWORD): self
    {
        return $this->post('login.submit', compact('login', 'password'));
    }

    private function token(): string
    {
        $this->get('login');
        if ($this->status === 303) {
            $this->get('profile.password');
        }
        return preg_match('/name="_token" value="([a-f0-9]+)"/', $this->body, $m) ? $m[1] : '';
    }

    private function send(string $route, array $query): self
    {
        global $port;
        curl_setopt($this->curl, CURLOPT_URL, "http://127.0.0.1:$port/index.php?" . http_build_query(['r' => $route] + $query));
        $this->body = (string) curl_exec($this->curl);
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->location = (string) curl_getinfo($this->curl, CURLINFO_REDIRECT_URL);
        return $this;
    }

    public function has(string $text): bool
    {
        return str_contains($this->body, $text);
    }
}

$passed = $failed = 0;
function check(string $what, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    if (!$ok) {
        echo "FAIL  $what" . ($detail === '' ? '' : " ($detail)") . PHP_EOL;
    }
}
function section(string $name): void
{
    echo "· $name" . PHP_EOL;
}
$as = static function (string $login): Browser {
    $b = (new Browser())->login($login);
    check("sign in as $login", $b->status === 303 && str_contains($b->location, 'r=dashboard'), "status $b->status");
    return $b;
};

$routes = require $root . '/config/routes.php';
$roles = require $root . '/config/permissions.php';

$logins = ['admin' => 'admin@mail.com', 'doctor' => 'YDS7L', 'nurse' => 'N4RSE', 'lab_technician' => 'BKTWQ', 'pharmacist' => 'PH4RM', 'accountant' => '5VIFT'];
$people = [];
$guest = new Browser();

if ($part === 'access') {
section('Every route refuses a visitor who is not signed in');
foreach ($routes as $name => [$method, , , $permission]) {
    if ($permission !== 'public') {
        $method === 'GET' ? $guest->get($name, ['id' => 1]) : $guest->post($name, [], ['id' => 1], false);
        check("$name is closed to visitors", $guest->status === 303 && str_ends_with($guest->location, 'r=login') && $guest->body === '', "status $guest->status");
    }
}

section('Every route follows the permission table for every role');
foreach ($logins as $role => $login) {
    $b = $people[$role] = $as($login);
    foreach ($routes as $name => [$method, , , $permission]) {
        if ($permission === 'public') {
            continue;
        }
        $allowed = $permission === 'auth' || $roles[$role] === ['*'] || in_array($permission, $roles[$role], true);
        // POSTs carry no token here, so an allowed one stops at the CSRF check (419) and changes nothing.
        $method === 'GET' ? $b->get($name, ['id' => 1, 'patient' => 1]) : $b->post($name, [], ['id' => 1], false);
        $ok = $allowed ? ($method === 'GET' ? !in_array($b->status, [403, 500], true) : $b->status === 419) : $b->status === 403;
        // These answer 403/404 for a second reason: not the author, or not the owner.
        $ok = $ok || ($name === 'records.edit' && $allowed && $b->status === 403 && $role !== 'admin');
        check("$role on $name", $ok, "status $b->status, allowed " . var_export($allowed, true));
    }
}

section('Every page opens for the administrator');
$admin = $people['admin'];
foreach ($routes as $name => [$method]) {
    if ($method === 'GET' && !in_array($name, ['login', 'forgot', 'avatar', 'patients.readmit', 'payroll.edit'], true)) {
        $admin->get($name, ['id' => 1, 'patient' => 1]);
        check("$name opens", $admin->status === 200 && $admin->has('</html>'), "status $admin->status");
    }
}
foreach (['records', 'prescriptions', 'vitals', 'labs', 'surgeries'] as $tab) {
    check("patient tab $tab", $admin->get('patients.show', ['id' => 3, 'tab' => $tab])->status === 200);
}
foreach ($routes as $name => [$method]) {
    if ($method === 'GET' && !str_contains($name, '.') && !in_array($name, ['login', 'forgot', 'dashboard', 'profile', 'avatar'], true)) {
        $admin->get($name, ['export' => 'csv']);
        check("$name exports", $admin->status === 200 && str_starts_with($admin->body, "\xEF\xBB\xBF"));
    }
}
check('unknown page is 404', $admin->get('nope')->status === 404);
check('deleting through a link is refused', $admin->get('vendors.delete', ['id' => 1])->status === 405 && Db::value('SELECT 1 FROM vendors WHERE id = 1'));

section('Holes from the first version stay closed');
check('nobody can register as administrator', $guest->get('register')->status === 404);
$evil = "' UNION SELECT 1,email,3,4,5,6,7,8,9,password_hash FROM users -- ";
check('injection in an id', $admin->get('patients.show', ['id' => $evil])->status === 404 && !$admin->has('$2y$'));
check('injection in a search', $admin->get('patients', ['q' => $evil])->status === 200 && !$admin->has('$2y$'));
check('injection at sign-in', (new Browser())->login("' OR 1=1 -- ", 'x')->status === 422);
check('POST without a token', $admin->post('vendors.delete', [], ['id' => 1], false)->status === 419);
check('security headers', str_contains(implode("\n", get_headers("http://127.0.0.1:$port/index.php?r=login")), "default-src 'self'"));

} else {
foreach ($logins as $role => $login) {
    $people[$role] = $as($login);
}
$admin = $people['admin'];

section('Patients');
$doctor = $people['doctor'];
$person = ['first_name' => '<script>alert(1)</script>', 'last_name' => '=HYPERLINK("x")', 'date_of_birth' => '1990-05-01', 'phone' => '555 0100', 'address' => 'Somewhere 1', 'patient_type' => 'inpatient', 'ailment' => 'Cough', 'allergies' => 'Nuts'];
$doctor->post('patients.store', $person);
$pid = (int) Db::value('SELECT MAX(id) FROM patients');
check('register', $doctor->status === 303 && $pid === 6);
$doctor->get('patients.show', ['id' => $pid]);
check('output is escaped', $doctor->has('&lt;script&gt;alert(1)') && !$doctor->has('<script>alert(1)'));
check('allergies are shown', $doctor->has('Nuts'));
foreach (['date_of_birth' => ['2999-01-01', '1990-02-31', 'x'], 'phone' => ['abc'], 'patient_type' => ['vip'], 'first_name' => ['', str_repeat('a', 101)]] as $field => $values) {
    foreach ($values as $value) {
        check("rejects $field '" . substr($value, 0, 12) . "'", $doctor->post('patients.store', [$field => $value] + $person)->status === 422);
    }
}
check('rejects an array where text belongs', $doctor->post('patients.store', ['first_name' => ['x']] + $person)->status === 422);
check('nothing invalid was saved', (int) Db::value('SELECT COUNT(*) FROM patients') === 6);
check('search by full name', $doctor->get('patients', ['q' => 'christine moore'])->has('PAT-4TLG7N') && !$doctor->has('PAT-DCR8K2'));
check('CSV cells cannot run as formulas', $admin->get('patients', ['export' => 'csv', 'q' => 'HYPERLINK'])->status === 200 && !preg_match('/(^|,)"?=/m', $admin->body));
Db::update('patients', $pid, ['first_name' => '=1+1']);
check('CSV formula is neutralised', $admin->get('patients', ['export' => 'csv', 'q' => 'HYPERLINK'])->has("'=1+1"));
check('active patient cannot be archived', $admin->post('patients.archive', [], ['id' => $pid]) && Db::value('SELECT archived_at FROM patients WHERE id = ?', [$pid]) === null);
$doctor->post('patients.discharge.save', ['notes' => 'Fine now'], ['id' => $pid]);
check('discharge closes the visit', Db::value("SELECT outcome FROM visits WHERE patient_id = ? AND ended_at IS NOT NULL", [$pid]) === 'discharged');
check('discharged patients cannot be transferred', $doctor->post('transfers.store', ['hospital' => 'X', 'transfer_date' => date('Y-m-d')], ['patient' => $pid])->status === 303 && !Db::value('SELECT 1 FROM transfers'));
$doctor->post('patients.readmit.save', ['patient_type' => 'outpatient', 'ailment' => 'Check-up'], ['id' => $pid]);
check('a new visit keeps the old one', (int) Db::value('SELECT COUNT(*) FROM visits WHERE patient_id = ?', [$pid]) === 2);
$doctor->post('transfers.store', ['hospital' => 'City Hospital', 'transfer_date' => date('Y-m-d')], ['patient' => $pid]);
$doctor->post('transfers.complete', [], ['id' => (int) Db::value('SELECT MAX(id) FROM transfers')]);
check('transfer completes', Db::value('SELECT CONCAT(p.status, t.status) FROM patients p JOIN transfers t ON t.patient_id = p.id WHERE p.id = ?', [$pid]) === 'transferredcompleted');
$admin->post('patients.archive', [], ['id' => $pid]);
check('archived patient is hidden from staff', $doctor->get('patients.show', ['id' => $pid])->status === 404);
check('archived patient is read-only', $admin->post('records.store', ['diagnosis' => 'x', 'notes' => 'y'], ['patient' => $pid])->status === 409);
$admin->post('patients.restore', [], ['id' => $pid]);
check('restore', $doctor->get('patients.show', ['id' => $pid])->status === 200);

section('Clinical work');
$doctor->post('records.store', ['diagnosis' => 'Flu', 'notes' => "Line one\nLine two"], ['patient' => 5]);
$rid = (int) Db::value('SELECT MAX(id) FROM medical_records');
check('record saved', $doctor->get('records.show', ['id' => $rid])->has("Line one<br>\nLine two"));
Db::update('medical_records', $rid, ['author_id' => 1]);
check('only the author edits a record', $doctor->post('records.update', ['diagnosis' => 'a', 'notes' => 'b'], ['id' => $rid])->status === 403);
$nurse = $people['nurse'];
$vitals = ['temperature' => '37.2', 'pulse' => '80', 'respiratory_rate' => '16', 'systolic' => '120', 'diastolic' => '80'];
check('vitals saved', $nurse->post('vitals.store', $vitals, ['patient' => 5])->status === 303);
check('swapped blood pressure rejected', $nurse->post('vitals.store', ['systolic' => '80', 'diastolic' => '120'] + $vitals, ['patient' => 5])->status === 422);
check('mistyped temperature rejected', $nurse->post('vitals.store', ['temperature' => '372'] + $vitals, ['patient' => 5])->status === 422);
check('staff vitals saved', $admin->post('vitals.staff.store', $vitals, ['id' => 2])->status === 303);
$doctor->post('labs.store', ['tests' => 'Blood count'], ['patient' => 5]);
$lid = (int) Db::value('SELECT MAX(id) FROM lab_tests');
$people['lab_technician']->post('labs.result.save', ['results' => 'Normal'], ['id' => $lid]);
check('lab result saved', Db::value('SELECT CONCAT(status, completed_by) FROM lab_tests WHERE id = ?', [$lid]) === 'completed3');
$surgery = ['procedure_name' => 'Repair', 'surgeon_id' => '2', 'scheduled_at' => '2030-01-02T09:30', 'status' => 'scheduled'];
$doctor->post('surgeries.store', $surgery, ['patient' => 1]);
check('surgery scheduled', Db::value("SELECT scheduled_at FROM surgeries WHERE procedure_name = 'Repair'") === '2030-01-02 09:30:00');
check('surgeon must be a doctor', $doctor->post('surgeries.store', ['surgeon_id' => '4'] + $surgery, ['patient' => 1])->status === 422);

section('Prescriptions and stock');
$pharmacist = $people['pharmacist'];
$stock = static fn(int $id): int => (int) Db::value('SELECT quantity FROM medicines WHERE id = ?', [$id]);
$prescribe = static function (array $items) use ($doctor): int {
    $doctor->post('prescriptions.store', ['diagnosis' => 'Test', 'instructions' => 'Take', 'medicine_id' => array_column($items, 0), 'dosage' => array_fill(0, count($items), '1 a day'), 'item_quantity' => array_column($items, 1)], ['patient' => 5]);
    return (int) Db::value('SELECT MAX(id) FROM prescriptions');
};
$rx = $prescribe([[1, 10], [2, 5]]);
$pharmacist->post('prescriptions.dispense', [], ['id' => $rx]);
check('dispensing reduces stock', $stock(1) === 490 && $stock(2) === 235);
Db::run('UPDATE prescriptions SET dispensed_at = NOW() - INTERVAL 1 HOUR WHERE id = ?', [$rx]);
$pharmacist->post('prescriptions.dispense', [], ['id' => $rx]);
check('cannot be dispensed twice', $stock(1) === 490);
$rx = $prescribe([[1, 10], [3, 13]]);
$pharmacist->post('prescriptions.dispense', [], ['id' => $rx]);
check('a shortage changes nothing', $stock(1) === 490 && $stock(3) === 12 && Db::value('SELECT status FROM prescriptions WHERE id = ?', [$rx]) === 'pending');
check('and the pharmacist is told which medicine', $pharmacist->get('prescriptions.show', ['id' => $rx])->has('Not enough Azithromycin'));
$rx = $prescribe([[1, 1]]);
$doctor->post('prescriptions.cancel', [], ['id' => $rx]);
$pharmacist->post('prescriptions.dispense', [], ['id' => $rx]);
check('cancelled stays cancelled', Db::value('SELECT status FROM prescriptions WHERE id = ?', [$rx]) === 'cancelled');
$before = $prescribe([]);
check('bad item is rejected', $prescribe([[1, -5]]) === $before && $doctor->status === 422 && $prescribe([[999, 1]]) === $before);

section('Stock, vendors and accounts');
$medicine = ['name' => 'Ibuprofen', 'barcode' => '999', 'category_id' => '2', 'vendor_id' => '', 'quantity' => '5', 'reorder_level' => '10'];
check('medicine added', $pharmacist->post('medicines.store', $medicine)->status === 303);
check('duplicate barcode rejected', $pharmacist->post('medicines.store', $medicine)->status === 422);
check('negative quantity rejected', $pharmacist->post('medicines.store', ['barcode' => '1000', 'quantity' => '-1'] + $medicine)->status === 422);
check('low stock filter', $pharmacist->get('medicines', ['stock' => 'low_stock'])->has('Ibuprofen') && !$pharmacist->has('Paracetamol'));
$mid = (int) Db::value("SELECT id FROM medicines WHERE barcode = '999'");
$pharmacist->post('medicines.update', ['name' => 'Ibuprofen 200'] + $medicine, ['id' => $mid]);
check('medicine edited', Db::value('SELECT name FROM medicines WHERE id = ?', [$mid]) === 'Ibuprofen 200');
$pharmacist->post('medicines.delete', [], ['id' => $mid]);
check('medicine deleted', !Db::value('SELECT 1 FROM medicines WHERE id = ?', [$mid]));
$admin->post('vendors.delete', [], ['id' => 1]);
check('vendor in use is kept', $admin->get('vendors')->has('cannot be deleted') && Db::value('SELECT 1 FROM vendors WHERE id = 1'));
$accountant = $people['accountant'];
check('account added', $accountant->post('accounts.store', ['name' => 'Rent', 'account_number' => '77', 'type' => 'payable', 'amount' => '10.55'])->status === 303);
check('three decimals rejected', $accountant->post('accounts.store', ['name' => 'Rent', 'account_number' => '78', 'type' => 'payable', 'amount' => '10.555'])->status === 422);

section('Payroll');
$pay = ['user_id' => '2', 'period' => '2030-01', 'salary' => '1000'];
$accountant->post('payroll.store', $pay);
$payId = (int) Db::value('SELECT MAX(id) FROM payrolls');
check('one payroll per month', $accountant->post('payroll.store', $pay)->status === 422);
check('own payslip opens', $doctor->get('payslips.show', ['id' => $payId])->status === 200);
check("someone else's payslip does not", $nurse->get('payslips.show', ['id' => $payId])->status === 404);
$accountant->post('payroll.pay', [], ['id' => $payId]);
check('a paid payroll is locked', $accountant->post('payroll.update', ['salary' => '9'] + $pay, ['id' => $payId])->status === 409);

section('Accounts and passwords');
$staff = ['first_name' => 'New', 'last_name' => 'Nurse', 'email' => 'new@mail.com', 'role' => 'nurse'];
$admin->post('staff.store', $staff);
preg_match('/<code class="secret">(\w+)</', $admin->body, $m);
$temporary = $m[1] ?? '';
$new = (new Browser())->login('new@mail.com', $temporary);
check('new member signs in with the temporary password', $new->status === 303);
check('and must change it first', str_contains($new->get('patients')->location, 'profile.password'));
check('short password rejected', $new->post('profile.password.save', ['current' => $temporary, 'password' => 'short', 'confirm' => 'short'])->status === 422);
$own = bin2hex(random_bytes(8));
$new->post('profile.password.save', ['current' => $temporary, 'password' => $own, 'confirm' => $own]);
check('after that the app opens', $new->get('patients')->status === 200);
$second = (new Browser())->login('new@mail.com', $own);
$uid = (int) Db::value("SELECT id FROM users WHERE email = 'new@mail.com'");
$own2 = bin2hex(random_bytes(8));
$new->post('profile.password.save', ['current' => $own, 'password' => $own2, 'confirm' => $own2]);
check('changing the password signs out other devices', $second->get('patients')->status === 303 && $new->get('patients')->status === 200);
$admin->post('staff.toggle', [], ['id' => $uid]);
check('deactivating ends the session', $new->get('patients')->status === 303);
check('and blocks sign-in', (new Browser())->login('new@mail.com', $own2)->status === 422);
$admin->post('staff.toggle', [], ['id' => 1]);
$admin->post('staff.update', ['first_name' => 'S', 'last_name' => 'A', 'email' => 'admin@mail.com', 'role' => 'nurse'], ['id' => 1]);
check('an administrator cannot lock themselves out', Db::value('SELECT CONCAT(role, is_active) FROM users WHERE id = 1') === 'admin1');
$guest->post('forgot.submit', ['login' => 'grace@mail.com']);
$guest->post('forgot.submit', ['login' => 'nobody@mail.com']);
check('reset request reaches the administrator', (int) Db::value('SELECT COUNT(*) FROM password_requests') === 1 && $admin->get('staff.requests')->has('grace@mail.com'));
$admin->post('staff.reset', [], ['id' => 5]);
check('reset ends the old session', $nurse->get('patients')->status === 303 && !Db::value("SELECT 1 FROM password_requests WHERE status = 'pending'"));
for ($i = 0; $i < 5; $i++) {
    (new Browser())->login('daniel@mail.com', 'wrong');
}
check('five wrong passwords lock the login', (new Browser())->login('daniel@mail.com')->has('Too many failed attempts'));

section('Photo upload');
$png = tempnam(sys_get_temp_dir(), 'hrm');
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
$doctor->post('profile.photo', ['photo' => new CURLFile($png, 'image/png', 'me.png')]);
$photo = (string) Db::value('SELECT photo FROM users WHERE id = 2');
check('image accepted and renamed', (bool) preg_match('/^[a-f0-9]{32}\.png$/', $photo) && $doctor->get('avatar')->body === file_get_contents($png));
file_put_contents($png, '<?php echo 1;');
$doctor->post('profile.photo', ['photo' => new CURLFile($png, 'image/png', 'shell.php')]);
check('disguised script rejected', Db::value('SELECT photo FROM users WHERE id = 2') === $photo);
unlink($png);
@unlink("$root/storage/uploads/$photo");

section('Audit log');
check('reading a file is logged', (bool) Db::value("SELECT 1 FROM audit_logs WHERE user_id = 2 AND action = 'patients.view' AND entity_id = ?", [$pid]));
check('failed sign-ins are logged', (bool) Db::value("SELECT 1 FROM audit_logs WHERE action = 'login.failed'"));
$guest->get('login');
check('sign out', $doctor->post('logout')->status === 303 && $doctor->get('patients')->status === 303);

}

echo "$part: $passed passed, $failed failed" . PHP_EOL;
exit($failed ? 1 : 0);
