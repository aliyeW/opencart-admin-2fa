<?php
namespace Admin2fa\Tests\Unit;

use Admin2fa\Base32;
use PHPUnit\Framework\TestCase;

final class Base32Test extends TestCase {
	public function testRfc4648Vectors(): void {
		// RFC 4648 section 10, without padding.
		$vectors = array('' => '', 'f' => 'MY', 'fo' => 'MZXQ', 'foo' => 'MZXW6', 'foob' => 'MZXW6YQ', 'fooba' => 'MZXW6YTB', 'foobar' => 'MZXW6YTBOI');

		foreach ($vectors as $plain => $encoded) {
			$this->assertSame($encoded, Base32::encode((string)$plain));

			if ($encoded !== '') {
				$this->assertSame((string)$plain, Base32::decode($encoded));
			}
		}
	}

	public function testDecodeIsForgiving(): void {
		$this->assertSame('foobar', Base32::decode('mzxw 6ytb-oi======'));
	}

	public function testRoundTripRandomBytes(): void {
		for ($i = 0; $i < 50; $i++) {
			$bytes = random_bytes(random_int(1, 40));
			$this->assertSame($bytes, Base32::decode(Base32::encode($bytes)));
		}
	}

	public function testRejectsInvalidCharacters(): void {
		$this->expectException(\InvalidArgumentException::class);
		Base32::decode('ABC1');
	}
}
