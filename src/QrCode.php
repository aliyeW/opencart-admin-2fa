<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Small QR Code encoder (ISO/IEC 18004) for otpauth:// URIs: byte mode, error correction level M, versions 1-20,
 * automatic mask selection, SVG output.
 *
 * It runs on the server, needs no GD/Imagick and sends nothing to third-party QR services, so the TOTP secret never
 * leaves the shop.
 */
final class QrCode {
	/**
	 * Level M block structure per version:
	 * [EC codewords per block, group 1 blocks, data codewords per group 1 block, group 2 blocks, data codewords per group 2 block]
	 */
	const BLOCKS_M = array(
		1 => array(10, 1, 16, 0, 0),
		2 => array(16, 1, 28, 0, 0),
		3 => array(26, 1, 44, 0, 0),
		4 => array(18, 2, 32, 0, 0),
		5 => array(24, 2, 43, 0, 0),
		6 => array(16, 4, 27, 0, 0),
		7 => array(18, 4, 31, 0, 0),
		8 => array(22, 2, 38, 2, 39),
		9 => array(22, 3, 36, 2, 37),
		10 => array(26, 4, 43, 1, 44),
		11 => array(30, 1, 50, 4, 51),
		12 => array(22, 6, 36, 2, 37),
		13 => array(22, 8, 37, 1, 38),
		14 => array(24, 4, 40, 5, 41),
		15 => array(24, 5, 41, 5, 42),
		16 => array(28, 7, 45, 3, 46),
		17 => array(28, 10, 46, 1, 47),
		18 => array(26, 9, 43, 4, 44),
		19 => array(26, 3, 44, 11, 45),
		20 => array(26, 3, 41, 13, 42),
	);

	const MAX_VERSION = 20;

	/**
	 * @param int $scale  pixels per module for the width/height attributes (the SVG itself scales freely)
	 * @param int $border quiet zone in modules (the standard asks for 4)
	 */
	public static function svg(string $text, int $scale = 5, int $border = 4): string {
		$matrix = self::matrix($text);
		$size = count($matrix);
		$full = $size + 2 * $border;
		$path = '';

		for ($y = 0; $y < $size; $y++) {
			$x = 0;

			while ($x < $size) {
				if (!$matrix[$y][$x]) {
					$x++;

					continue;
				}

				$start = $x;

				while ($x < $size && $matrix[$y][$x]) {
					$x++;
				}

				$run = $x - $start;
				$path .= 'M' . ($start + $border) . ' ' . ($y + $border) . 'h' . $run . 'v1h-' . $run . 'z';
			}
		}

		$pixels = $full * $scale;

		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $full . ' ' . $full . '" width="' . $pixels . '" height="' . $pixels
			. '" shape-rendering="crispEdges" role="img" aria-hidden="true" focusable="false">'
			. '<rect width="' . $full . '" height="' . $full . '" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
	}

	/**
	 * @return bool[][] modules[y][x]; true is a dark module
	 */
	public static function matrix(string $text): array {
		$length = strlen($text);
		$version = 0;

		for ($v = 1; $v <= self::MAX_VERSION; $v++) {
			if (4 + ($v <= 9 ? 8 : 16) + 8 * $length <= self::dataCodewords($v) * 8) {
				$version = $v;

				break;
			}
		}

		if ($version === 0) {
			throw new \InvalidArgumentException('The text is too long for this QR encoder.');
		}

		$codewords = self::encodeData($text, $version);
		$sequence = self::addErrorCorrection($codewords, $version);

		$size = 17 + 4 * $version;
		$modules = array_fill(0, $size, array_fill(0, $size, false));
		$function = $modules;

		self::drawFunctionPatterns($modules, $function, $version, $size);
		self::drawCodewords($modules, $function, $size, $sequence);

		$best = null;
		$bestPenalty = PHP_INT_MAX;

		for ($mask = 0; $mask < 8; $mask++) {
			$candidate = self::applyMask($modules, $function, $size, $mask);
			self::drawFormatBits($candidate, $function, $size, $mask);
			$penalty = self::penalty($candidate, $size);

			if ($penalty < $bestPenalty) {
				$bestPenalty = $penalty;
				$best = $candidate;
			}
		}

		return $best;
	}

	public static function dataCodewords(int $version): int {
		$spec = self::BLOCKS_M[$version];

		return $spec[1] * $spec[2] + $spec[3] * $spec[4];
	}

	/**
	 * Total codewords a version holds (data + error correction), from the module count of the symbol.
	 */
	public static function totalCodewords(int $version): int {
		$modules = (16 * $version + 128) * $version + 64;

		if ($version >= 2) {
			$alignment = intdiv($version, 7) + 2;
			$modules -= (25 * $alignment - 10) * $alignment - 55;

			if ($version >= 7) {
				$modules -= 36;
			}
		}

		return intdiv($modules, 8);
	}

	private static function encodeData(string $text, int $version): array {
		$bits = array();
		$length = strlen($text);
		self::appendBits($bits, 0x4, 4);
		self::appendBits($bits, $length, $version <= 9 ? 8 : 16);

		for ($i = 0; $i < $length; $i++) {
			self::appendBits($bits, ord($text[$i]), 8);
		}

		$capacity = self::dataCodewords($version) * 8;
		self::appendBits($bits, 0, min(4, $capacity - count($bits)));
		self::appendBits($bits, 0, (8 - count($bits) % 8) % 8);

		for ($pad = 0xEC; count($bits) < $capacity; $pad ^= 0xEC ^ 0x11) {
			self::appendBits($bits, $pad, 8);
		}

		$codewords = array();

		for ($i = 0, $total = count($bits); $i < $total; $i += 8) {
			$byte = 0;

			for ($j = 0; $j < 8; $j++) {
				$byte = ($byte << 1) | $bits[$i + $j];
			}

			$codewords[] = $byte;
		}

		return $codewords;
	}

	private static function appendBits(array &$bits, int $value, int $count): void {
		for ($i = $count - 1; $i >= 0; $i--) {
			$bits[] = ($value >> $i) & 1;
		}
	}

	private static function addErrorCorrection(array $data, int $version): array {
		list($ecLength, $groupOne, $groupOneLength, $groupTwo, $groupTwoLength) = self::BLOCKS_M[$version];
		$divisor = self::reedSolomonDivisor($ecLength);
		$blocks = array();
		$ecBlocks = array();
		$offset = 0;

		for ($i = 0; $i < $groupOne + $groupTwo; $i++) {
			$length = $i < $groupOne ? $groupOneLength : $groupTwoLength;
			$block = array_slice($data, $offset, $length);
			$offset += $length;
			$blocks[] = $block;
			$ecBlocks[] = self::reedSolomonRemainder($block, $divisor);
		}

		$result = array();
		$longest = max($groupOneLength, $groupTwoLength);

		for ($i = 0; $i < $longest; $i++) {
			foreach ($blocks as $block) {
				if ($i < count($block)) {
					$result[] = $block[$i];
				}
			}
		}

		for ($i = 0; $i < $ecLength; $i++) {
			foreach ($ecBlocks as $block) {
				$result[] = $block[$i];
			}
		}

		return $result;
	}

	private static function gfMultiply(int $x, int $y): int {
		$z = 0;

		for ($i = 7; $i >= 0; $i--) {
			$z = ($z << 1) ^ (($z >> 7) * 0x11D);
			$z ^= (($y >> $i) & 1) * $x;
		}

		return $z;
	}

	private static function reedSolomonDivisor(int $degree): array {
		$result = array_fill(0, $degree, 0);
		$result[$degree - 1] = 1;
		$root = 1;

		for ($i = 0; $i < $degree; $i++) {
			for ($j = 0; $j < $degree; $j++) {
				$result[$j] = self::gfMultiply($result[$j], $root);

				if ($j + 1 < $degree) {
					$result[$j] ^= $result[$j + 1];
				}
			}

			$root = self::gfMultiply($root, 0x02);
		}

		return $result;
	}

	private static function reedSolomonRemainder(array $data, array $divisor): array {
		$result = array_fill(0, count($divisor), 0);

		foreach ($data as $byte) {
			$factor = $byte ^ array_shift($result);
			$result[] = 0;

			foreach ($divisor as $i => $coefficient) {
				$result[$i] ^= self::gfMultiply($coefficient, $factor);
			}
		}

		return $result;
	}

	private static function setFunction(array &$modules, array &$function, int $x, int $y, bool $dark): void {
		$modules[$y][$x] = $dark;
		$function[$y][$x] = true;
	}

	private static function drawFunctionPatterns(array &$modules, array &$function, int $version, int $size): void {
		for ($i = 0; $i < $size; $i++) {
			self::setFunction($modules, $function, 6, $i, $i % 2 === 0);
			self::setFunction($modules, $function, $i, 6, $i % 2 === 0);
		}

		foreach (array(array(3, 3), array($size - 4, 3), array(3, $size - 4)) as $centre) {
			for ($dy = -4; $dy <= 4; $dy++) {
				for ($dx = -4; $dx <= 4; $dx++) {
					$x = $centre[0] + $dx;
					$y = $centre[1] + $dy;

					if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
						$distance = max(abs($dx), abs($dy));
						self::setFunction($modules, $function, $x, $y, $distance !== 2 && $distance !== 4);
					}
				}
			}
		}

		$positions = self::alignmentPositions($version, $size);
		$count = count($positions);

		for ($i = 0; $i < $count; $i++) {
			for ($j = 0; $j < $count; $j++) {
				if (($i === 0 && $j === 0) || ($i === 0 && $j === $count - 1) || ($i === $count - 1 && $j === 0)) {
					continue;
				}

				for ($dy = -2; $dy <= 2; $dy++) {
					for ($dx = -2; $dx <= 2; $dx++) {
						self::setFunction($modules, $function, $positions[$i] + $dx, $positions[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
					}
				}
			}
		}

		// Reserve the format areas now; the real bits are drawn per mask.
		self::drawFormatBits($modules, $function, $size, 0);

		if ($version >= 7) {
			$remainder = $version;

			for ($i = 0; $i < 12; $i++) {
				$remainder = ($remainder << 1) ^ (($remainder >> 11) * 0x1F25);
			}

			$bits = ($version << 12) | $remainder;

			for ($i = 0; $i < 18; $i++) {
				$dark = (($bits >> $i) & 1) === 1;
				$a = $size - 11 + $i % 3;
				$b = intdiv($i, 3);
				self::setFunction($modules, $function, $a, $b, $dark);
				self::setFunction($modules, $function, $b, $a, $dark);
			}
		}
	}

	private static function alignmentPositions(int $version, int $size): array {
		if ($version === 1) {
			return array();
		}

		$count = intdiv($version, 7) + 2;
		$step = intdiv($version * 4 + $count * 2 + 1, $count * 2 - 2) * 2;
		$result = array();

		for ($i = 0; $i < $count - 1; $i++) {
			$result[] = $size - 7 - $i * $step;
		}

		$result[] = 6;

		return array_reverse($result);
	}

	private static function drawFormatBits(array &$modules, array &$function, int $size, int $mask): void {
		// Error correction level M is 0b00, so the data is the mask number alone.
		$data = $mask;
		$remainder = $data;

		for ($i = 0; $i < 10; $i++) {
			$remainder = ($remainder << 1) ^ (($remainder >> 9) * 0x537);
		}

		$bits = (($data << 10) | $remainder) ^ 0x5412;
		$bit = function ($i) use ($bits) {
			return (($bits >> $i) & 1) === 1;
		};

		for ($i = 0; $i < 6; $i++) {
			self::setFunction($modules, $function, 8, $i, $bit($i));
		}

		self::setFunction($modules, $function, 8, 7, $bit(6));
		self::setFunction($modules, $function, 8, 8, $bit(7));
		self::setFunction($modules, $function, 7, 8, $bit(8));

		for ($i = 9; $i < 15; $i++) {
			self::setFunction($modules, $function, 14 - $i, 8, $bit($i));
		}

		for ($i = 0; $i < 8; $i++) {
			self::setFunction($modules, $function, $size - 1 - $i, 8, $bit($i));
		}

		for ($i = 8; $i < 15; $i++) {
			self::setFunction($modules, $function, 8, $size - 15 + $i, $bit($i));
		}

		self::setFunction($modules, $function, 8, $size - 8, true);
	}

	private static function drawCodewords(array &$modules, array $function, int $size, array $codewords): void {
		$total = count($codewords) * 8;
		$i = 0;

		for ($right = $size - 1; $right >= 1; $right -= 2) {
			if ($right === 6) {
				$right = 5;
			}

			for ($vertical = 0; $vertical < $size; $vertical++) {
				for ($j = 0; $j < 2; $j++) {
					$x = $right - $j;
					$upward = (($right + 1) & 2) === 0;
					$y = $upward ? $size - 1 - $vertical : $vertical;

					if (!$function[$y][$x] && $i < $total) {
						$modules[$y][$x] = (($codewords[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
						$i++;
					}
				}
			}
		}
	}

	private static function applyMask(array $modules, array $function, int $size, int $mask): array {
		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if ($function[$y][$x]) {
					continue;
				}

				switch ($mask) {
					case 0: $invert = ($x + $y) % 2 === 0; break;
					case 1: $invert = $y % 2 === 0; break;
					case 2: $invert = $x % 3 === 0; break;
					case 3: $invert = ($x + $y) % 3 === 0; break;
					case 4: $invert = (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0; break;
					case 5: $invert = ($x * $y % 2 + $x * $y % 3) === 0; break;
					case 6: $invert = ($x * $y % 2 + $x * $y % 3) % 2 === 0; break;
					default: $invert = (($x + $y) % 2 + $x * $y % 3) % 2 === 0;
				}

				if ($invert) {
					$modules[$y][$x] = !$modules[$y][$x];
				}
			}
		}

		return $modules;
	}

	/**
	 * Standard penalty rules N1-N4; the lowest score gives the easiest symbol to scan.
	 */
	private static function penalty(array $modules, int $size): int {
		$penalty = 0;
		$lines = array();

		for ($y = 0; $y < $size; $y++) {
			$row = '';
			$column = '';

			for ($x = 0; $x < $size; $x++) {
				$row .= $modules[$y][$x] ? '1' : '0';
				$column .= $modules[$x][$y] ? '1' : '0';
			}

			$lines[] = $row;
			$lines[] = $column;
		}

		foreach ($lines as $line) {
			// N1: runs of five or more modules of one colour.
			if (preg_match_all('/0{5,}|1{5,}/', $line, $runs)) {
				foreach ($runs[0] as $run) {
					$penalty += 3 + strlen($run) - 5;
				}
			}

			// N3: finder-like 1:1:3:1:1 patterns with four light modules on one side (quiet zone counts as light).
			$padded = '0000' . $line . '0000';

			for ($i = 0, $limit = strlen($padded) - 11; $i <= $limit; $i++) {
				$window = substr($padded, $i, 11);

				if ($window === '10111010000' || $window === '00001011101') {
					$penalty += 40;
				}
			}
		}

		$dark = 0;

		for ($y = 0; $y < $size; $y++) {
			for ($x = 0; $x < $size; $x++) {
				if ($modules[$y][$x]) {
					$dark++;
				}

				// N2: 2x2 blocks of one colour.
				if ($x < $size - 1 && $y < $size - 1) {
					$colour = $modules[$y][$x];

					if ($modules[$y][$x + 1] === $colour && $modules[$y + 1][$x] === $colour && $modules[$y + 1][$x + 1] === $colour) {
						$penalty += 3;
					}
				}
			}
		}

		// N4: distance of the dark share from 50 %.
		$percent = $dark * 100 / ($size * $size);
		$penalty += 10 * (int)floor(abs($percent - 50) / 5);

		return $penalty;
	}
}
