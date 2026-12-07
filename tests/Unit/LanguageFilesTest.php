<?php
namespace Admin2fa\Tests\Unit;

use Admin2fa\View;
use PHPUnit\Framework\TestCase;

/**
 * Every translation must define the same keys as English, and English must cover every string the stand-alone
 * pages use, so no page ever shows a raw key.
 */
final class LanguageFilesTest extends TestCase {
	private static function load(string $file): array {
		$_ = array();
		require $file;

		return $_;
	}

	public function testTranslationsAreComplete(): void {
		$dir = dirname(__DIR__, 2) . '/platforms/shared/language/';
		$english = self::load($dir . 'en-gb.php');

		foreach (array_keys(View::STRINGS) as $key) {
			if (!in_array($key, array('lang', 'dir'), true)) {
				$this->assertArrayHasKey($key, $english, 'en-gb is missing ' . $key);
			}
		}

		foreach (glob($dir . '*.php') as $file) {
			$strings = self::load($file);
			$name = basename($file);

			$this->assertSame(array(), array_values(array_diff(array_keys($english), array_keys($strings))), $name . ' is missing keys');
			$this->assertSame(array(), array_values(array_diff(array_keys($strings), array_keys($english))), $name . ' has unknown keys');

			foreach ($strings as $key => $value) {
				$this->assertNotSame('', trim($value), $name . ': empty ' . $key);
				$this->assertSame(substr_count($english[$key], '%s'), substr_count($value, '%s'), $name . ': placeholders differ in ' . $key);
			}
		}
	}
}
