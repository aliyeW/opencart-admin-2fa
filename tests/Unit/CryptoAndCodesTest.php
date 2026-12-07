<?php
namespace Admin2fa\Tests\Unit;

use Admin2fa\QrCode;
use Admin2fa\RecoveryCodes;
use Admin2fa\Vault;
use PHPUnit\Framework\TestCase;

final class CryptoAndCodesTest extends TestCase {
	public function testVaultRoundTripAndTamperDetection(): void {
		$vault = new Vault(random_bytes(32));
		$blob = $vault->encrypt('JBSWY3DPEHPK3PXP');

		$this->assertStringStartsWith('v1.', $blob);
		$this->assertNotSame($blob, $vault->encrypt('JBSWY3DPEHPK3PXP'), 'a fresh IV per encryption');
		$this->assertSame('JBSWY3DPEHPK3PXP', $vault->decrypt($blob));

		$tampered = substr($blob, 0, -2) . (substr($blob, -2, 1) === 'A' ? 'B' : 'A') . substr($blob, -1);
		$this->expectException(\RuntimeException::class);
		$vault->decrypt($tampered);
	}

	public function testVaultRejectsForeignKey(): void {
		$blob = (new Vault(random_bytes(32)))->encrypt('secret');
		$this->expectException(\RuntimeException::class);
		(new Vault(random_bytes(32)))->decrypt($blob);
	}

	public function testKeyFileIsCreatedOnceAndInertOverHttp(): void {
		$dir = sys_get_temp_dir() . '/admin2fa-test-' . bin2hex(random_bytes(4));
		$file = $dir . '/secret.key.php';

		Vault::createFile($file);
		$first = file_get_contents($file);
		Vault::createFile($file);

		$this->assertSame($first, file_get_contents($file), 'an existing key is never replaced');
		$this->assertStringStartsWith("<?php exit; ?>\n", $first);
		$this->assertSame('0600', substr(sprintf('%o', fileperms($file)), -4));
		$this->assertSame('ok', Vault::fromFile($file)->decrypt(Vault::fromFile($file)->encrypt('ok')));

		unlink($file);
		rmdir($dir);
	}

	public function testMacIsKeyedAndStable(): void {
		$key = random_bytes(32);

		$this->assertSame((new Vault($key))->mac('x'), (new Vault($key))->mac('x'));
		$this->assertNotSame((new Vault($key))->mac('x'), (new Vault(random_bytes(32)))->mac('x'));
	}

	public function testRecoveryCodes(): void {
		$codes = RecoveryCodes::generate(10);

		$this->assertCount(10, $codes);
		$this->assertCount(10, array_unique($codes));

		foreach ($codes as $code) {
			$this->assertMatchesRegularExpressionCompat('/^[A-HJ-NP-Z2-9]{5}-[A-HJ-NP-Z2-9]{5}$/', $code);
			$this->assertSame(str_replace('-', '', $code), RecoveryCodes::normalize(strtolower(' ' . $code . ' ')));
		}

		$this->assertNull(RecoveryCodes::normalize('ABCDE-FGHI1'), 'digit 1 is not in the alphabet');
		$this->assertNull(RecoveryCodes::normalize('123456'));
	}

	public function testQrBlockTableMatchesSymbolCapacity(): void {
		for ($version = 1; $version <= QrCode::MAX_VERSION; $version++) {
			$spec = QrCode::BLOCKS_M[$version];
			$this->assertSame(QrCode::totalCodewords($version), QrCode::dataCodewords($version) + $spec[0] * ($spec[1] + $spec[3]), 'version ' . $version);
		}
	}

	public function testQrStructure(): void {
		$matrix = QrCode::matrix('otpauth://totp/Shop:admin?secret=JBSWY3DPEHPK3PXP&issuer=Shop');
		$size = count($matrix);

		$this->assertSame(0, ($size - 17) % 4);

		// Finder patterns: dark 7x7 ring with a dark 3x3 centre in three corners.
		foreach (array(array(0, 0), array($size - 7, 0), array(0, $size - 7)) as $corner) {
			list($x, $y) = $corner;
			$this->assertTrue($matrix[$y][$x] && $matrix[$y + 6][$x + 6] && $matrix[$y + 3][$x + 3]);
			$this->assertFalse($matrix[$y + 1][$x + 1]);
		}

		$this->assertTrue($matrix[$size - 8][8], 'dark module');
		$this->assertStringContainsString('<svg', QrCode::svg('x'));
	}

	public function testQrRejectsOversizedInput(): void {
		$this->expectException(\InvalidArgumentException::class);
		QrCode::matrix(str_repeat('a', 700));
	}

	private function assertMatchesRegularExpressionCompat(string $pattern, string $value): void {
		$this->assertSame(1, preg_match($pattern, $value), $value);
	}
}
