<?php
namespace Admin2fa\Tests\Unit;

use Admin2fa\Base32;
use Admin2fa\Totp;
use PHPUnit\Framework\TestCase;

final class TotpTest extends TestCase {
	const RFC_KEY = '12345678901234567890';

	public function testRfc6238Sha1Vectors(): void {
		// RFC 6238 appendix B (SHA1); 6-digit codes are the last six digits of the 8-digit values.
		$vectors = array(59 => '287082', 1111111109 => '081804', 1111111111 => '050471', 1234567890 => '005924', 2000000000 => '279037', 20000000000 => '353130');

		foreach ($vectors as $time => $code) {
			$this->assertSame($code, Totp::code(self::RFC_KEY, Totp::timestep($time)));
		}
	}

	public function testVerifyAcceptsAdjacentStepsOnly(): void {
		$time = 1700000000;
		$step = Totp::timestep($time);

		$this->assertSame($step - 1, Totp::verify(self::RFC_KEY, Totp::code(self::RFC_KEY, $step - 1), 1, 0, $time));
		$this->assertSame($step + 1, Totp::verify(self::RFC_KEY, Totp::code(self::RFC_KEY, $step + 1), 1, 0, $time));
		$this->assertNull(Totp::verify(self::RFC_KEY, Totp::code(self::RFC_KEY, $step - 2), 1, 0, $time));
		$this->assertNull(Totp::verify(self::RFC_KEY, Totp::code(self::RFC_KEY, $step - 1), 0, 0, $time));
	}

	public function testReplayIsRejected(): void {
		$time = 1700000000;
		$step = Totp::timestep($time);
		$code = Totp::code(self::RFC_KEY, $step);

		$this->assertSame($step, Totp::verify(self::RFC_KEY, $code, 1, $step - 1, $time));
		$this->assertNull(Totp::verify(self::RFC_KEY, $code, 1, $step, $time));
	}

	public function testNormalize(): void {
		$this->assertSame('123456', Totp::normalize(' 123 456 '));
		$this->assertSame('123456', Totp::normalize('123-456'));
		$this->assertNull(Totp::normalize('12345'));
		$this->assertNull(Totp::normalize('1234567'));
		$this->assertNull(Totp::normalize('12345a'));
		$this->assertNull(Totp::verify(self::RFC_KEY, 'abcdef'));
	}

	public function testGeneratedSecretsAreStrongAndDistinct(): void {
		$a = Totp::generateSecret();
		$b = Totp::generateSecret();

		$this->assertSame(32, strlen($a));
		$this->assertSame(20, strlen(Base32::decode($a)));
		$this->assertNotSame($a, $b);
	}

	public function testUri(): void {
		$uri = Totp::uri('JBSWY3DPEHPK3PXP', 'admin', 'My Shop: Main');

		$this->assertSame('otpauth://totp/My%20Shop%20Main:admin?secret=JBSWY3DPEHPK3PXP&algorithm=SHA1&digits=6&period=30&issuer=My%20Shop%20Main', $uri);
	}
}
