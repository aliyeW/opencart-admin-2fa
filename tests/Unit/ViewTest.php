<?php
namespace Admin2fa\Tests\Unit;

use Admin2fa\QrCode;
use Admin2fa\View;
use PHPUnit\Framework\TestCase;

/**
 * The stand-alone pages are sent with a nonce-based Content-Security-Policy. Anything the policy would block
 * (an inline style attribute, an inline event handler, a script or style without the nonce) would silently break
 * the page in the browser, so every template is checked here.
 */
final class ViewTest extends TestCase {
	private static function pages(): array {
		$form = array('action' => 'https://shop.test/admin/', 'nonce' => 'n', 'error' => 'Wrong', 'username' => 'admin', 'logout' => 'https://shop.test/out', 'back' => 'https://shop.test/admin/');

		return array(
			'challenge'          => array('challenge', $form + array('recovery_open' => true)),
			'setup'              => array('setup', $form + array('required' => false, 'moving' => false, 'qr' => QrCode::svg('otpauth://totp/Shop:admin?secret=JBSWY3DPEHPK3PXP'), 'secret' => 'JBSWY3DPEHPK3PXP', 'uri' => 'otpauth://totp/Shop:admin?secret=JBSWY3DPEHPK3PXP')),
			'setup (required)'   => array('setup', array('back' => '') + $form + array('required' => true, 'moving' => false, 'qr' => '<svg></svg>', 'secret' => 'JBSWY3DPEHPK3PXP', 'uri' => 'otpauth://totp/x')),
			'setup (moving)'     => array('setup', $form + array('required' => false, 'moving' => true, 'qr' => '<svg></svg>', 'secret' => 'JBSWY3DPEHPK3PXP', 'uri' => 'otpauth://totp/x')),
			'manage'             => array('manage', $form + array('since' => '2026-01-01 00:00:00', 'codes_left' => 9, 'required' => false, 'move_open' => false)),
			'manage (required)'  => array('manage', $form + array('since' => '2026-01-01 00:00:00', 'codes_left' => 9, 'required' => true, 'move_open' => true)),
			'codes'              => array('codes', array('codes' => array('AAAAA-BBBBB', 'CCCCC-DDDDD'), 'continue' => 'https://shop.test/admin/', 'issuer' => 'Shop')),
			'notice'             => array('notice', array('heading' => 'H', 'message' => 'M', 'kind' => 'error', 'link' => 'https://shop.test/out', 'link_text' => 'Sign out'))
		);
	}

	public function testEveryPageWorksUnderItsContentSecurityPolicy(): void {
		foreach (self::pages() as $name => $page) {
			$result = View::page(200, $page[0], $page[1], array());

			$this->assertSame(200, $result['status']);
			$this->assertSame(1, preg_match("/script-src 'nonce-([A-Za-z0-9_-]{24})'/", $result['csp'], $match), $name);
			$nonce = $match[1];

			$this->assertStringContainsString("style-src 'nonce-" . $nonce . "'", $result['csp']);
			$this->assertStringContainsString("default-src 'none'", $result['csp']);
			$this->assertStringContainsString("form-action 'self'", $result['csp']);
			$this->assertStringContainsString("frame-ancestors 'none'", $result['csp']);

			$this->assertSame(1, preg_match_all('/<style\b/', $result['html']), $name);
			$this->assertStringContainsString('<style nonce="' . $nonce . '">', $result['html'], $name);
			$this->assertSame(preg_match_all('/<script\b/', $result['html']), substr_count($result['html'], '<script nonce="' . $nonce . '">'), $name . ': script without nonce');
			$this->assertSame(0, preg_match('/\sstyle\s*=/i', $result['html']), $name . ': inline style attribute');
			$this->assertSame(0, preg_match('/\son[a-z]+\s*=/i', $result['html']), $name . ': inline event handler');
			$this->assertSame(0, preg_match('/\s(?:src|href)\s*=\s*"(?:https?:)?\/\/(?!shop\.test\/)/i', $result['html']), $name . ': resource from another host');
		}
	}

	public function testEachPageGetsAFreshNonce(): void {
		$first = View::page(200, 'notice', self::pages()['notice'][1], array());
		$second = View::page(200, 'notice', self::pages()['notice'][1], array());

		$this->assertNotSame($first['csp'], $second['csp']);
	}
}
