<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * RFC 4648 base32 (uppercase alphabet, no padding), the format authenticator apps expect.
 */
final class Base32 {
	const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	public static function encode(string $bytes): string {
		$out = '';
		$buffer = 0;
		$bits = 0;
		$length = strlen($bytes);

		for ($i = 0; $i < $length; $i++) {
			$buffer = ($buffer << 8) | ord($bytes[$i]);
			$bits += 8;

			while ($bits >= 5) {
				$bits -= 5;
				$out .= self::ALPHABET[($buffer >> $bits) & 31];
			}

			$buffer &= (1 << $bits) - 1;
		}

		if ($bits > 0) {
			$out .= self::ALPHABET[($buffer << (5 - $bits)) & 31];
		}

		return $out;
	}

	/**
	 * Accepts lower case, spaces, hyphens and "=" padding, as people copy secrets in many shapes.
	 *
	 * @throws \InvalidArgumentException on characters outside the alphabet
	 */
	public static function decode(string $text): string {
		$clean = strtoupper((string)preg_replace('/[\s=-]+/', '', $text));

		if ($clean === '' || !preg_match('/^[A-Z2-7]+$/D', $clean)) {
			throw new \InvalidArgumentException('Invalid base32 input.');
		}

		$out = '';
		$buffer = 0;
		$bits = 0;
		$length = strlen($clean);

		for ($i = 0; $i < $length; $i++) {
			$buffer = ($buffer << 5) | strpos(self::ALPHABET, $clean[$i]);
			$bits += 5;

			if ($bits >= 8) {
				$bits -= 8;
				$out .= chr(($buffer >> $bits) & 0xFF);
				$buffer &= (1 << $bits) - 1;
			}
		}

		return $out;
	}
}
