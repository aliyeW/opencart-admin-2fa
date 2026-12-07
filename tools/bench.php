<?php
/**
 * Measures what the gate adds to an admin request in the common case: an administrator whose session is already
 * verified. Per request the adapters read the key file and check one HMAC session marker; no database query runs.
 *
 * Usage: php tools/bench.php [iterations]
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}

$root = dirname(__DIR__);

require $root . '/src/autoload.php';
require $root . '/tests/MemoryStore.php';

$iterations = isset($argv[1]) ? max(1000, (int)$argv[1]) : 20000;
$dir = sys_get_temp_dir() . '/admin2fa-bench-' . bin2hex(random_bytes(4));
$keyFile = $dir . '/secret.key.php';
\Admin2fa\Vault::createFile($keyFile);

$store = new \Admin2fa\Tests\MemoryStore();
$session = array('user_token' => bin2hex(random_bytes(16)));
$user = array('id' => 1, 'username' => 'admin', 'token' => $session['user_token']);
$request = array('get' => array('route' => 'catalog/product'), 'post' => array(), 'server' => array('REQUEST_METHOD' => 'GET'));
$urls = array('current' => 'c', 'logout' => 'l', 'setup' => 's', 'dashboard' => 'd');

/**
 * One admin request as the adapters run it.
 */
$run = function () use ($keyFile, $store, &$session, $user, $request, $urls) {
	$vault = \Admin2fa\Vault::fromFile($keyFile);
	$service = new \Admin2fa\Service($store, $vault, array());
	$gate = new \Admin2fa\Gate($service, $vault, \Admin2fa\Gate::POLICY_OPTIONAL, function () {
		return array();
	});

	return $gate->handle('catalog/product', $user, $request, $session, $urls);
};

// Enrol the user and mark the session as verified, as after a successful sign-in.
$vault = \Admin2fa\Vault::fromFile($keyFile);
$service = new \Admin2fa\Service($store, $vault, array());
$secret = $service->pendingSecret(1);
$service->confirm(1, \Admin2fa\Totp::code(\Admin2fa\Base32::decode($secret), \Admin2fa\Totp::timestep()));
$session['admin_2fa_verified'] = $vault->mac('session|verified|1|' . $session['user_token']);

if ($run() !== null) {
	fwrite(STDERR, "The benchmark session is not verified.\n");
	exit(1);
}

$reads = $store->reads;
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
	$run();
}

$elapsed = microtime(true) - $start;

unlink($keyFile);
rmdir($dir);

printf("PHP %s, %d verified admin requests: %.1f microseconds each, %d storage reads.\n", PHP_VERSION, $iterations, $elapsed / $iterations * 1e6, $store->reads - $reads);
