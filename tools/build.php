<?php
/**
 * Builds the installable packages:
 *
 *   dist/admin_2fa_oc3.ocmod.zip   OpenCart 3.0.x   (Extensions > Installer)
 *   dist/admin_2fa.ocmod.zip       OpenCart 4.0.2+  (Extensions > Installer; OpenCart 4 takes the extension code
 *                                                    from the file name, so this one must not be renamed)
 *
 * Usage: php tools/build.php
 *
 * The archives are reproducible: entries are sorted and carry a fixed date, so the same sources give the same bytes.
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}

if (!class_exists('ZipArchive')) {
	fwrite(STDERR, "The zip extension (ZipArchive) is required.\n");
	exit(1);
}

$root = dirname(__DIR__);

require $root . '/src/autoload.php';

$composer = json_decode((string)file_get_contents($root . '/composer.json'), true);
$homepage = is_array($composer) && !empty($composer['homepage']) ? $composer['homepage'] : '';
$author = is_array($composer) && !empty($composer['authors'][0]['name']) ? $composer['authors'][0]['name'] : 'Admin 2FA contributors';
// Every file in platforms/shared/language/ is a translation; its name is the OpenCart language code (en-gb, de-de...).
$languages = array_map(function ($file) {
	return basename($file, '.php');
}, glob($root . '/platforms/shared/language/*.php'));
sort($languages, SORT_STRING);

/**
 * @return array<string, string> archive path => file contents
 */
function admin2fa_core_files(string $root, string $prefix): array {
	$files = array();

	foreach (glob($root . '/src/*.php') as $file) {
		$files[$prefix . basename($file)] = file_get_contents($file);
	}

	foreach (glob($root . '/src/views/*.php') as $file) {
		$files[$prefix . 'views/' . basename($file)] = file_get_contents($file);
	}

	return $files;
}

function admin2fa_zip(string $target, array $files): void {
	ksort($files, SORT_STRING);

	if (is_file($target)) {
		unlink($target);
	}

	$zip = new ZipArchive();

	if ($zip->open($target, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
		throw new RuntimeException('Cannot create ' . $target);
	}

	// 2026-01-01 00:00:00 UTC: a fixed date keeps the archive reproducible.
	$mtime = 1767225600;

	foreach ($files as $name => $contents) {
		$zip->addFromString($name, $contents);

		if (method_exists($zip, 'setMtimeName')) {
			$zip->setMtimeName($name, $mtime);
		}

		$zip->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, 0100644 << 16);
	}

	if (!$zip->close()) {
		throw new RuntimeException('Cannot write ' . $target);
	}
}

$license = file_get_contents($root . '/LICENSE');
$dist = $root . '/dist';

if (!is_dir($dist) && !mkdir($dist, 0755)) {
	fwrite(STDERR, "Cannot create dist/.\n");
	exit(1);
}

// OpenCart 3.0.x: everything under upload/ is copied into the store.
$oc3 = admin2fa_core_files($root, 'upload/system/library/admin2fa/');
$oc3['upload/admin/controller/extension/module/admin_2fa.php'] = file_get_contents($root . '/platforms/opencart-3/upload/admin/controller/extension/module/admin_2fa.php');
$oc3['upload/admin/view/template/extension/module/admin_2fa.twig'] = file_get_contents($root . '/platforms/opencart-3/upload/admin/view/template/extension/module/admin_2fa.twig');

foreach ($languages as $code) {
	$oc3['upload/admin/language/' . $code . '/extension/module/admin_2fa.php'] = file_get_contents($root . '/platforms/shared/language/' . $code . '.php');
}

$oc3['LICENSE.txt'] = $license;

// OpenCart 4.0.2+: the archive root becomes extension/admin_2fa/.
$oc4 = admin2fa_core_files($root, 'system/library/admin2fa/');
$oc4['admin/controller/module/admin_2fa.php'] = file_get_contents($root . '/platforms/opencart-4/admin/controller/module/admin_2fa.php');
$oc4['admin/view/template/module/admin_2fa.twig'] = file_get_contents($root . '/platforms/opencart-4/admin/view/template/module/admin_2fa.twig');

foreach ($languages as $code) {
	$oc4['admin/language/' . $code . '/module/admin_2fa.php'] = file_get_contents($root . '/platforms/shared/language/' . $code . '.php');
}

$oc4['install.json'] = json_encode(array(
	'name'        => 'Admin 2FA (TOTP)',
	'description' => 'Two-factor authentication for the admin panel: authenticator-app codes (TOTP), recovery codes, lockout and an audit log.',
	'version'     => ADMIN2FA_VERSION,
	'author'      => $author,
	'link'        => $homepage
), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
$oc4['LICENSE.txt'] = $license;

admin2fa_zip($dist . '/admin_2fa_oc3.ocmod.zip', $oc3);
admin2fa_zip($dist . '/admin_2fa.ocmod.zip', $oc4);

foreach (array('admin_2fa_oc3.ocmod.zip', 'admin_2fa.ocmod.zip') as $name) {
	printf("%-26s %7d bytes  sha256 %s\n", $name, filesize($dist . '/' . $name), hash_file('sha256', $dist . '/' . $name));
}

printf("Admin 2FA %s built.\n", ADMIN2FA_VERSION);
