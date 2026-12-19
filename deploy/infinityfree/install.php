<?php
// One-time installer for REED on InfinityFree (deploy/infinityfree/build.php copies it to
// public/install-<random>.php). Opened in the browser after the upload: checks the hosting, takes the
// database details and the first Super Admin, creates the tables, loads the catalog, writes .env and
// deletes itself. Only someone who knows the database password can finish it, and it refuses once
// .env exists. Passwords typed here go to the database and .env on the server only.

$appDir = dirname(__DIR__);
$envFile = $appDir.'/.env';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function field($name)
{
    return isset($_POST[$name]) && is_string($_POST[$name]) ? trim($_POST[$name]) : '';
}

function secret($name)
{
    return isset($_POST[$name]) && is_string($_POST[$name]) ? $_POST[$name] : '';
}

/** A .env value that reads back exactly (checked with Dotenv::parse before anything is written). */
function env_value($v)
{
    if (preg_match('/^[A-Za-z0-9_.\/:@+=-]*$/', $v)) {
        return $v;
    }

    return strpos($v, "'") === false ? "'".$v."'" : '"'.addcslashes($v, '"\\$').'"';
}

// 0. Unpack the upload bundle (upload.py --bundle sends a few zip parts instead of thousands of files,
// because InfinityFree's FTP needs seconds per file). Runs in short steps that the browser chains with
// a refresh, so no single request hits the host's time limit; each part is deleted once unpacked.
$parts = is_file($envFile) ? [] : (glob($appDir.'/reed-bundle-*.zip') ?: []);
natsort($parts);
if ($parts) {
    $part = reset($parts);
    $from = isset($_GET['from']) ? max(0, (int) $_GET['from']) : 0;
    $deadline = microtime(true) + 8;
    $safe = function ($name) {
        return $name !== '' && $name[0] !== '/' && strpos($name, '\\') === false && strpos($name, ':') === false
            && ! in_array('..', explode('/', $name), true);
    };
    $problem = null;
    $names = [];
    try {
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($part) !== true) {
                throw new RuntimeException('could not open '.basename($part));
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $names[] = $zip->getNameIndex($i);
            }
        } elseif (class_exists('PharData')) {
            $zip = new PharData($part);
            foreach (new RecursiveIteratorIterator($zip, RecursiveIteratorIterator::SELF_FIRST) as $entry) {
                $path = str_replace('\\', '/', $entry->getPathname());
                $names[] = substr($path, strpos($path, '.zip/') + 5).($entry->isDir() ? '/' : '');
            }
            sort($names);
        } else {
            throw new RuntimeException('this host has neither ZipArchive nor PharData, so the bundle cannot be unpacked. Upload the files one by one with upload.py (without --bundle) instead.');
        }
        $total = count($names);
        $i = $from;
        while ($i < $total && microtime(true) < $deadline) {
            $batch = [];
            foreach (array_slice($names, $i, 200) as $name) {
                if (! $safe($name)) {
                    throw new RuntimeException('unsafe path in bundle: '.$name);
                }
                if (substr($name, -1) === '/') {
                    @mkdir($appDir.'/'.$name, 0755, true);
                } else {
                    $batch[] = $name;
                }
            }
            if ($batch && ! ($zip instanceof PharData ? $zip->extractTo($appDir, $batch, true) : $zip->extractTo($appDir, $batch))) {
                throw new RuntimeException('extracting failed near '.$batch[0]);
            }
            $i += 200;
        }
        if ($zip instanceof ZipArchive) {
            $zip->close();
        }
        $zip = null;
        if ($i >= $total) {
            if (! @unlink($part)) {
                throw new RuntimeException('could not delete '.basename($part).' after unpacking it');
            }
            $next = '?from=0';
            $done = $total;
        } else {
            $next = '?from='.$i;
            $done = $i;
        }
    } catch (Throwable $e) {
        $problem = $e->getMessage();
    }
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $self = h(basename(__FILE__));
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">';
    if (! $problem) {
        echo '<meta http-equiv="refresh" content="0;url='.$self.h($next).'">';
    }
    echo '<title>Unpacking REED</title><style>body{margin:0;padding:48px 16px;background:#0b0d12;color:#eef1f6;font:16px/1.6 system-ui,sans-serif}main{width:min(560px,100%);margin:0 auto}.logo{color:#f5c542;font:800 28px/1 system-ui,sans-serif}p{color:#a9b2c3}.alert{padding:14px 16px;border-left:4px solid #ff8a7a;background:#2a1715;color:#eef1f6}</style></head><body><main><p class="logo">REED.</p>';
    if ($problem) {
        echo '<h1>Unpacking stopped</h1><p class="alert">'.h($problem).'</p><p><a style="color:#f5c542" href="'.$self.'?from='.(int) $from.'">Try again</a></p>';
    } else {
        echo '<h1>Unpacking the files</h1><p>'.h(basename($part)).': '.(int) $done.' of '.(int) $total.' entries. '.(count($parts) - ($done >= $total ? 1 : 0)).' part(s) left. Keep this page open; it continues by itself.</p>';
    }
    echo '</main></body></html>';
    exit;
}

// 1. Is the hosting ready?
$checks = [];
$checks[] = [PHP_VERSION_ID >= 80300, 'PHP '.PHP_VERSION,
    'REED needs PHP 8.3 or newer. In the InfinityFree control panel open "Alter PHP Config" / "PHP Version", choose 8.3 or newer, then reload this page.'];
$missing = [];
foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'ctype', 'fileinfo', 'session'] as $ext) {
    if (! extension_loaded($ext)) {
        $missing[] = $ext;
    }
}
$checks[] = [! $missing, $missing ? 'Missing PHP extensions: '.implode(', ', $missing) : 'PHP extensions present',
    'This host does not offer an extension REED needs.'];
$checks[] = [is_file($appDir.'/vendor/autoload.php'), 'Application files found',
    'The vendor folder is missing. Upload the whole htdocs folder from the build again.'];
$writable = is_writable($appDir) && is_writable($appDir.'/storage') && is_writable($appDir.'/bootstrap/cache') && is_writable(__DIR__.'/storage');
$checks[] = [$writable, 'Folders are writable',
    'htdocs, storage, bootstrap/cache and public/storage must be writable (permission 755).'];
$ready = true;
foreach ($checks as $c) {
    $ready = $ready && $c[0];
}
$https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$host = isset($_SERVER['HTTP_HOST']) && preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'example.com';

$state = 'form';
$errors = [];
$deleted = false;

if (is_file($envFile)) {
    $state = 'installed';
    @unlink(__FILE__);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    $db = ['host' => field('db_host'), 'name' => field('db_name'), 'user' => field('db_user'), 'pass' => secret('db_pass')];
    $admin = ['name' => field('admin_name'), 'email' => strtolower(field('admin_email')), 'pass' => secret('admin_pass'), 'pass2' => secret('admin_pass2')];
    $url = rtrim(field('site_url'), '/');

    if ($db['host'] === '' || $db['name'] === '' || $db['user'] === '' || $db['pass'] === '') {
        $errors[] = 'Fill in all four database fields.';
    } elseif (! preg_match('/^([A-Za-z0-9.-]+)(?::(\d{2,5}))?$/', $db['host'], $m)) {
        $errors[] = 'The database host is a name such as sql123.infinityfree.com, without http://.';
    } else {
        $db['host'] = $m[1];
        $db['port'] = isset($m[2]) ? $m[2] : '3306';
    }
    if ($admin['pass'] !== $admin['pass2']) {
        $errors[] = 'The two admin passwords are different. Type the same password twice.';
    }
    if (! preg_match('#^https?://[A-Za-z0-9.-]+(:\d+)?$#', $url)) {
        $errors[] = 'Write the site address in full, without a slash at the end, for example https://reed.example.com';
    }

    if (! $errors) {
        try {
            $pdo = new PDO('mysql:host='.$db['host'].';port='.$db['port'].';dbname='.$db['name'].';charset=utf8mb4', $db['user'], $db['pass'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10]);
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            if ($tables && ! in_array('migrations', $tables, true)) {
                $errors[] = 'The database "'.$db['name'].'" already holds other tables (for example '.$tables[0].'). Create a new, empty database for REED.';
            }
            $pdo = null;
        } catch (PDOException $e) {
            // MySQL's own reason (access denied, unknown database, host unreachable) names the user, host
            // and database but never the password; the password is scrubbed anyway in case a driver echoes it.
            $reason = $db['pass'] !== '' ? str_replace($db['pass'], '***', $e->getMessage()) : $e->getMessage();
            $errors[] = 'Could not connect to the database. Check the host, database name, user and password in the MySQL Databases page of the control panel.';
            $errors[] = 'MySQL said: '.$reason;
        }
    }

    if (! $errors) {
        $env = [
            'APP_NAME' => 'REED', 'APP_ENV' => 'production', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_DEBUG' => 'false', 'APP_URL' => $url, 'APP_LOCALE' => 'en', 'APP_FALLBACK_LOCALE' => 'en',
            'LOG_CHANNEL' => 'stack', 'LOG_STACK' => 'single', 'LOG_LEVEL' => 'warning',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => $db['host'], 'DB_PORT' => $db['port'],
            'DB_DATABASE' => $db['name'], 'DB_USERNAME' => $db['user'], 'DB_PASSWORD' => $db['pass'], 'DB_ENGINE' => 'InnoDB',
            'SESSION_DRIVER' => 'database', 'SESSION_LIFETIME' => '120',
            'SESSION_SECURE_COOKIE' => strpos($url, 'https://') === 0 ? 'true' : 'false',
            'CACHE_STORE' => 'database', 'QUEUE_CONNECTION' => 'sync',
            'FILESYSTEM_DISK' => 'public', 'PUBLIC_STORAGE_ROOT' => 'public/storage', 'MAIL_MAILER' => 'log',
        ];
        $text = "# Written by the REED installer. Holds the database password: never share or commit this file.\n";
        foreach ($env as $k => $v) {
            $text .= $k.'='.env_value($v)."\n";
        }

        try {
            require $appDir.'/vendor/autoload.php';
            if (Dotenv\Dotenv::parse($text) !== $env) {
                throw new RuntimeException('The database password contains characters that cannot be stored safely.');
            }
            // Laravel reads these instead of .env, so .env is written only after everything worked
            // and a failed attempt can simply be repeated.
            foreach ($env as $k => $v) {
                $_ENV[$k] = $_SERVER[$k] = $v;
                putenv($k.'='.$v);
            }
            $app = require $appDir.'/bootstrap/app.php';
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();

            $check = Illuminate\Support\Facades\Validator::make(
                ['name' => $admin['name'], 'email' => $admin['email'], 'password' => $admin['pass']],
                ['name' => ['required', 'string', 'min:2', 'max:40'], 'email' => ['required', 'email:rfc', 'max:255'],
                    'password' => ['required', Illuminate\Validation\Rules\Password::defaults()]],
                [], ['name' => 'admin name', 'email' => 'admin email', 'password' => 'admin password']);
            if ($check->fails()) {
                throw new InvalidArgumentException(implode(' ', $check->errors()->all()));
            }

            foreach ([['migrate', ['--force' => true]], ['db:seed', ['--force' => true]]] as $step) {
                if ($kernel->call($step[0], $step[1]) !== 0) {
                    throw new RuntimeException($step[0].' failed: '.trim($kernel->output()));
                }
            }

            $user = App\Models\User::firstOrNew(['email' => $admin['email']]);
            $user->name = $admin['name'];
            $user->password = $admin['pass']; // hashed by the model
            $user->role = App\Models\User::ROLE_SUPER_ADMIN;
            $user->is_active = true;
            if (! $user->email_verified_at) {
                $user->email_verified_at = now();
            }
            $user->save();

            if (file_put_contents($envFile, $text) === false) {
                throw new RuntimeException('Could not write .env in htdocs. Make htdocs writable (755) and try again.');
            }
            @chmod($envFile, 0640);
            $state = 'done';
            $deleted = @unlink(__FILE__);
        } catch (InvalidArgumentException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            $errors[] = 'Installation stopped: '.$e->getMessage().' Nothing is lost: fix the problem and press Install REED again.';
        }
    }
}
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Install REED</title>
<style>
:root { --bg: #0b0d12; --panel: #141821; --line: #2a3140; --ink: #eef1f6; --ink-2: #a9b2c3; --gold: #f5c542; --danger: #ff8a7a; --ok: #7bd88f; }
* { box-sizing: border-box; }
body { margin: 0; padding: 48px 16px; background: var(--bg); color: var(--ink); font: 16px/1.6 system-ui, -apple-system, "Segoe UI", sans-serif; }
main { width: min(560px, 100%); margin: 0 auto; }
.logo { margin: 0 0 32px; color: var(--gold); font: 800 28px/1 system-ui, sans-serif; letter-spacing: -0.02em; }
h1 { margin: 0; font-size: 28px; line-height: 1.2; }
h2 { margin: 0 0 4px; font-size: 18px; }
p { margin: 12px 0 0; color: var(--ink-2); }
ul.checks { list-style: none; margin: 24px 0 0; padding: 0; }
ul.checks li { padding: 10px 0; border-bottom: 1px solid var(--line); }
ul.checks p { margin: 4px 0 0; font-size: 15px; }
.yes { color: var(--ok); } .no { color: var(--danger); }
.alert { margin-top: 24px; padding: 14px 16px; border-left: 4px solid var(--danger); background: #2a1715; }
.alert p { margin: 0; color: var(--ink); } .alert p + p { margin-top: 8px; }
.note { margin-top: 24px; padding: 14px 16px; border-left: 4px solid var(--gold); background: #241f0f; color: var(--ink); }
fieldset { margin: 32px 0 0; padding: 0; border: 0; }
legend { padding: 0; }
label { display: block; margin: 18px 0 6px; font-weight: 600; font-size: 14px; }
.help { margin: 6px 0 0; font-size: 14px; }
input { width: 100%; min-height: 48px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 8px; background: var(--panel); color: var(--ink); font: inherit; }
input:focus { border-color: var(--gold); }
:focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; }
button, a.btn { display: inline-block; margin-top: 32px; min-height: 48px; padding: 12px 24px; border: 0; border-radius: 8px; background: var(--gold); color: #1a1405; font: 700 15px system-ui, sans-serif; text-decoration: none; cursor: pointer; }
button:disabled { opacity: .6; cursor: wait; }
a.btn + a.btn { margin-left: 12px; background: var(--panel); color: var(--ink); border: 1px solid var(--line); }
</style>
</head>
<body>
<main>
<p class="logo">REED.</p>
<?php if ($state === 'done'): ?>
    <h1>REED is installed</h1>
    <p>The catalog is loaded and the Super Admin account <strong><?= h($admin['email']) ?></strong> is ready.</p>
    <p class="note"><?= $deleted ? 'This installer has deleted itself, so this page cannot be opened again.' : 'Delete this installer file from htdocs/public with the File Manager. It must not stay on the server.' ?></p>
    <a class="btn" href="/">Open the site</a><a class="btn" href="/admin/login">Sign in to the admin</a>
<?php elseif ($state === 'installed'): ?>
    <h1>REED is already installed</h1>
    <p>Sign in at the <a href="/admin/login" style="color: var(--gold)">admin login page</a>. If this page still opens, delete the installer file from htdocs/public.</p>
<?php else: ?>
    <h1>Install REED</h1>
    <p>Enter the MySQL database you created in the InfinityFree control panel and the first Super Admin account, then press Install REED. It takes about half a minute.</p>

    <ul class="checks" aria-label="Hosting checks">
        <?php foreach ($checks as $c): ?>
            <li><strong class="<?= $c[0] ? 'yes' : 'no' ?>"><?= $c[0] ? 'Ready' : 'Not ready' ?>:</strong> <?= h($c[1]) ?><?php if (! $c[0]): ?><p><?= h($c[2]) ?></p><?php endif ?></li>
        <?php endforeach ?>
    </ul>
    <?php if (! $https): ?>
        <p class="note">This page was opened over http. If the site has an SSL certificate, open it with https:// instead, so that sign-in cookies are sent securely.</p>
    <?php endif ?>

    <?php if ($errors): ?>
        <div class="alert" role="alert"><?php foreach ($errors as $e): ?><p><?= h($e) ?></p><?php endforeach ?></div>
    <?php endif ?>

    <?php if ($ready): ?>
    <form method="post" autocomplete="off">
        <fieldset>
            <legend><h2>Database</h2></legend>
            <p class="help">All four values are on the MySQL Databases page of the InfinityFree control panel. The password is your hosting account password.</p>
            <label for="db_host">MySQL host name</label>
            <input id="db_host" name="db_host" required value="<?= h(field('db_host')) ?>" placeholder="sql123.infinityfree.com">
            <label for="db_name">Database name</label>
            <input id="db_name" name="db_name" required value="<?= h(field('db_name')) ?>" placeholder="if0_12345678_reed">
            <label for="db_user">MySQL user name</label>
            <input id="db_user" name="db_user" required value="<?= h(field('db_user')) ?>" placeholder="if0_12345678">
            <label for="db_pass">MySQL password</label>
            <input id="db_pass" name="db_pass" type="password" required autocomplete="new-password">
        </fieldset>
        <fieldset>
            <legend><h2>First Super Admin</h2></legend>
            <p class="help">Used to sign in to the admin at /admin/login. More staff can be added there later.</p>
            <label for="admin_name">Display name</label>
            <input id="admin_name" name="admin_name" required minlength="2" maxlength="40" value="<?= h(field('admin_name') !== '' ? field('admin_name') : 'REED Admin') ?>">
            <label for="admin_email">Email</label>
            <input id="admin_email" name="admin_email" type="email" required value="<?= h(field('admin_email')) ?>" autocomplete="email">
            <label for="admin_pass">Password</label>
            <input id="admin_pass" name="admin_pass" type="password" required minlength="8" autocomplete="new-password" aria-describedby="admin_pass_help">
            <p class="help" id="admin_pass_help">At least 8 characters, with letters and numbers.</p>
            <label for="admin_pass2">Repeat the password</label>
            <input id="admin_pass2" name="admin_pass2" type="password" required minlength="8" autocomplete="new-password">
        </fieldset>
        <fieldset>
            <legend><h2>Site address</h2></legend>
            <label for="site_url">Address</label>
            <input id="site_url" name="site_url" required value="<?= h(field('site_url') !== '' ? field('site_url') : ($https ? 'https://' : 'http://').$host) ?>">
        </fieldset>
        <button type="submit">Install REED</button>
    </form>
    <script>
        document.querySelector('form').addEventListener('submit', function (e) {
            var b = e.target.querySelector('button');
            b.disabled = true;
            b.textContent = 'Installing, keep this page open';
        });
    </script>
    <?php else: ?>
        <p class="note">Fix the items marked Not ready, then reload this page.</p>
    <?php endif ?>
<?php endif ?>
</main>
</body>
</html>
