<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Single-use backup codes for a lost phone: "ABCDE-FGH23", 10 characters from a 32-symbol alphabet without the
 * look-alikes I, O, 0 and 1 (50 bits each). Only keyed hashes of the codes are stored.
 */
final class RecoveryCodes {
	const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	const LENGTH = 10;

	/**
	 * @return string[]
	 */
	public static function generate(int $count = 10): array {
		$codes = array();

		while (count($codes) < $count) {
			$bytes = random_bytes(self::LENGTH);
			$raw = '';

			for ($i = 0; $i < self::LENGTH; $i++) {
				// 256 is a multiple of 32, so masking keeps the distribution uniform.
				$raw .= self::ALPHABET[ord($bytes[$i]) & 31];
			}

			$codes[substr($raw, 0, 5) . '-' . substr($raw, 5)] = true;
		}

		return array_keys($codes);
	}

	/**
	 * Upper-cases and drops separators; returns null when the result cannot be a recovery code.
	 */
	public static function normalize(string $input): ?string {
		$clean = strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $input));

		if (strlen($clean) !== self::LENGTH || strspn($clean, self::ALPHABET) !== self::LENGTH) {
			return null;
		}

		return $clean;
	}
}
