<?php
declare(strict_types=1);

/**
 * Re-creates minimal data/config.php and data/config-internal.php before docker-entrypoint.sh
 * when running on ephemeral container storage (e.g. Render Free) against an already-installed DB.
 */

$dataDir = '/var/www/html/data';
$configPath = $dataDir . '/config.php';
$internalPath = $dataDir . '/config-internal.php';

if (is_file($internalPath)) {
    $existingInternal = @include $internalPath;
    if (is_array($existingInternal) && ($existingInternal['isInstalled'] ?? false) === true) {
        exit(0);
    }
}

$host = trim((string) getenv('ESPOCRM_DATABASE_HOST'));
$dbName = trim((string) getenv('ESPOCRM_DATABASE_NAME'));
$user = trim((string) getenv('ESPOCRM_DATABASE_USER'));
$password = (string) getenv('ESPOCRM_DATABASE_PASSWORD');
$platform = trim((string) (getenv('ESPOCRM_DATABASE_PLATFORM') ?: 'Mysql'));
$port = trim((string) getenv('ESPOCRM_DATABASE_PORT'));
$siteUrl = trim((string) (getenv('ESPOCRM_SITE_URL') ?: 'http://localhost'));

if ($host === '' || $dbName === '' || $user === '') {
    exit(0);
}

$isPg = strcasecmp($platform, 'Postgresql') === 0;
$resolvedPort = $port !== '' ? (int) $port : ($isPg ? 5432 : 3306);
$dsn = $isPg
    ? sprintf('pgsql:host=%s;port=%d;dbname=%s', $host, $resolvedPort, $dbName)
    : sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $resolvedPort, $dbName);

try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 15,
    ]);
    $checkSql = $isPg
        ? 'SELECT 1 FROM "user" WHERE deleted = false LIMIT 1'
        : 'SELECT 1 FROM `user` WHERE deleted = 0 LIMIT 1';
    $stmt = $pdo->query($checkSql);
    $row = $stmt !== false ? $stmt->fetchColumn() : false;
    if ($row === false) {
        exit(0);
    }
} catch (Throwable) {
    // Database is not initialized yet or unreachable; let official docker-entrypoint.sh handle normal install.
    exit(0);
}

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}

$defaultConfigPath = '/var/www/html/application/Espo/Resources/defaults/config.php';
$config = [];
if (is_file($defaultConfigPath)) {
    $defaults = @include $defaultConfigPath;
    if (is_array($defaults)) {
        $config = $defaults;
    }
}
unset($config['database']);

if (is_file($configPath)) {
    $loaded = @include $configPath;
    if (is_array($loaded)) {
        $config = array_merge($config, $loaded);
    }
}
if (empty($config['version']) || $config['version'] === '@@version') {
    $config['version'] = '10.1.5';
}
$config['useCache'] = $config['useCache'] ?? true;
$config['siteUrl'] = $siteUrl;

$internal = [
    'database' => [
        'host' => $host,
        'port' => $resolvedPort,
        'charset' => $isPg ? 'utf8' : 'utf8mb4',
        'dbname' => $dbName,
        'user' => $user,
        'password' => $password,
        'platform' => $isPg ? 'Postgresql' : 'Mysql',
    ],
    'isInstalled' => true,
    'cryptKey' => bin2hex(random_bytes(16)),
    'hashSecretKey' => bin2hex(random_bytes(16)),
    'actualDatabaseType' => $isPg ? 'postgresql' : 'mariadb',
    'microtimeInternal' => microtime(true),
];

file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");
file_put_contents($internalPath, "<?php\nreturn " . var_export($internal, true) . ";\n");
fwrite(STDOUT, "[railway-entrypoint] Detected existing EspoCRM database; restored installed config.\n");
