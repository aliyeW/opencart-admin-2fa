<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Encrypts TOTP secrets at rest (AES-256-GCM) and keys the hashes of recovery codes and session markers
 * (HMAC-SHA256).
 *
 * The master key lives in a file under OpenCart's storage directory, not in the database, so an SQL injection or
 * a leaked database dump does not reveal any secret. The file starts with "<?php exit; ?>": if a misconfigured
 * server ever serves the storage directory, PHP executes the file and prints nothing.
 */
final class Vault {
	const FILE_HEADER = "<?php exit; ?>\n";
	const PREFIX = 'v1.';
	const AAD = 'admin2fa';

	/** @var string */
	private $encryptionKey;

	/** @var string */
	private $macKey;

	public function __construct(string $master) {
		if (strlen($master) !== 32) {
			throw new \InvalidArgumentException('The master key must be 32 bytes.');
		}

		// Separate subkeys for separate purposes.
		$this->encryptionKey = hash_hmac('sha256', 'admin2fa/encrypt/v1', $master, true);
		$this->macKey = hash_hmac('sha256', 'admin2fa/mac/v1', $master, true);
	}

	public static function fromFile(string $path): self {
		if (!is_file($path) || !is_readable($path)) {
			throw new \RuntimeException('The 2FA key file is missing or unreadable: ' . basename($path));
		}

		$content = (string)file_get_contents($path);
		$newline = strpos($content, "\n");
		$encoded = trim($newline === false ? $content : substr($content, $newline + 1));
		$master = base64_decode($encoded, true);

		if ($master === false || strlen($master) !== 32) {
			throw new \RuntimeException('The 2FA key file is damaged: ' . basename($path));
		}

		return new self($master);
	}

	/**
	 * Creates the key file once. An existing key is kept, so reinstalling the extension never orphans secrets.
	 */
	public static function createFile(string $path): void {
		$directory = dirname($path);

		if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
			throw new \RuntimeException('Cannot create the directory for the 2FA key: ' . $directory);
		}

		if (is_file($path)) {
			return;
		}

		$temporary = $path . '.' . bin2hex(random_bytes(6)) . '.tmp';

		if (file_put_contents($temporary, self::FILE_HEADER . base64_encode(random_bytes(32)) . "\n", LOCK_EX) === false) {
			throw new \RuntimeException('Cannot write the 2FA key file in ' . $directory);
		}

		@chmod($temporary, 0600);

		if (!@rename($temporary, $path)) {
			@unlink($temporary);

			throw new \RuntimeException('Cannot move the 2FA key file into place: ' . $path);
		}
	}

	public function encrypt(string $plaintext): string {
		$iv = random_bytes(12);
		$tag = '';
		$ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $this->encryptionKey, OPENSSL_RAW_DATA, $iv, $tag, self::AAD, 16);

		if ($ciphertext === false) {
			throw new \RuntimeException('Encryption failed.');
		}

		return self::PREFIX . rtrim(strtr(base64_encode($iv . $tag . $ciphertext), '+/', '-_'), '=');
	}

	public function decrypt(string $blob): string {
		if (strncmp($blob, self::PREFIX, strlen(self::PREFIX)) !== 0) {
			throw new \RuntimeException('Unknown secret format.');
		}

		$encoded = strtr(substr($blob, strlen(self::PREFIX)), '-_', '+/');
		$encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
		$raw = base64_decode($encoded, true);

		if ($raw === false || strlen($raw) < 29) {
			throw new \RuntimeException('The stored secret is damaged.');
		}

		$plaintext = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $this->encryptionKey, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), self::AAD);

		if ($plaintext === false) {
			throw new \RuntimeException('The stored secret cannot be decrypted with this key file.');
		}

		return $plaintext;
	}

	/**
	 * Keyed hash (hex) for recovery codes and session markers.
	 */
	public function mac(string $data): string {
		return hash_hmac('sha256', $data, $this->macKey);
	}
}
