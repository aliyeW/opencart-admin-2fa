<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Time-based one-time passwords (RFC 6238) with the parameters every authenticator app supports:
 * HMAC-SHA1, 6 digits, 30-second steps.
 */
final class Totp {
	const DIGITS = 6;
	const PERIOD = 30;

	/**
	 * A new base32 secret from the operating system's CSPRNG (160 bits by default, as RFC 4226 recommends).
	 */
	public static function generateSecret(int $bytes = 20): string {
		if ($bytes < 16) {
			throw new \InvalidArgumentException('A TOTP secret must be at least 128 bits.');
		}

		return Base32::encode(random_bytes($bytes));
	}

	public static function timestep(?int $time = null): int {
		return intdiv($time === null ? time() : $time, self::PERIOD);
	}

	/**
	 * The code for one time step (HOTP with dynamic truncation, RFC 4226 section 5.3).
	 *
	 * @param string $key raw secret bytes (not base32)
	 */
	public static function code(string $key, int $step): string {
		$counter = pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF);
		$hash = hash_hmac('sha1', $counter, $key, true);
		$offset = ord($hash[19]) & 0x0F;
		$value = ((ord($hash[$offset]) & 0x7F) << 24)
			| (ord($hash[$offset + 1]) << 16)
			| (ord($hash[$offset + 2]) << 8)
			| ord($hash[$offset + 3]);

		return str_pad((string)($value % 1000000), self::DIGITS, '0', STR_PAD_LEFT);
	}

	/**
	 * "123 456", "123-456" and "123456" are the same code; anything else is not a code.
	 */
	public static function normalize(string $input): ?string {
		$digits = (string)preg_replace('/[\s-]+/', '', $input);

		return preg_match('/^[0-9]{6}$/D', $digits) ? $digits : null;
	}

	/**
	 * Checks a code against the current step and $window steps on either side.
	 *
	 * Every candidate is compared with hash_equals and the loop never exits early, so the timing does not depend
	 * on which step matched. A code whose step is not greater than $afterStep was already used (replay) and fails.
	 *
	 * @return int|null the matching time step, or null
	 */
	public static function verify(string $key, string $input, int $window = 1, int $afterStep = 0, ?int $time = null): ?int {
		$code = self::normalize($input);

		if ($code === null) {
			return null;
		}

		$window = max(0, min(2, $window));
		$now = self::timestep($time);
		$match = null;

		for ($i = -$window; $i <= $window; $i++) {
			$step = $now + $i;
			$equal = hash_equals(self::code($key, $step), $code);

			if ($equal && $match === null && $step > $afterStep) {
				$match = $step;
			}
		}

		return $match;
	}

	/**
	 * otpauth:// URI understood by Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden, Aegis.
	 */
	public static function uri(string $secret, string $account, string $issuer): string {
		$issuer = trim(str_replace(':', '', $issuer));
		$account = trim(str_replace(':', '', $account));
		$label = $issuer !== '' ? rawurlencode($issuer) . ':' . rawurlencode($account) : rawurlencode($account);
		$query = 'secret=' . $secret . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;

		if ($issuer !== '') {
			$query .= '&issuer=' . rawurlencode($issuer);
		}

		return 'otpauth://totp/' . $label . '?' . $query;
	}
}
