<?php
/**
 * Admin 2FA for OpenCart: registers a lazy autoloader for the framework-free core. Only the classes a request
 * needs are loaded; an already verified admin request loads five small files and never the QR encoder.
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
if (!defined('ADMIN2FA_VERSION')) {
	define('ADMIN2FA_VERSION', '1.0.0');

	spl_autoload_register(function ($class) {
		if (strncmp($class, 'Admin2fa\\', 9) === 0 && preg_match('/^[A-Za-z0-9]+$/', substr($class, 9))) {
			$file = __DIR__ . '/' . substr($class, 9) . '.php';

			if (is_file($file)) {
				require $file;
			}
		}
	});
}
