<?php
namespace Admin2fa\Tests\Unit;

use Admin2fa\Base32;
use Admin2fa\Gate;
use Admin2fa\Service;
use Admin2fa\Tests\MemoryStore;
use Admin2fa\Totp;
use Admin2fa\Vault;
use PHPUnit\Framework\TestCase;

final class GateTest extends TestCase {
	/** @var MemoryStore */
	private $store;

	/** @var Vault */
	private $vault;

	/** @var int */
	private $now = 1700000000;

	/** @var array */
	private $session;

	protected function setUp(): void {
		$this->store = new MemoryStore();
		$this->vault = new Vault(random_bytes(32));
		$this->session = array('user_token' => 'token-one');
	}

	private function gate(string $policy = Gate::POLICY_OPTIONAL): Gate {
		$clock = function () {
			return $this->now;
		};
		$service = new Service($this->store, $this->vault, array('window' => 1, 'attempts' => 5, 'lockout' => 15, 'issuer' => 'Test Shop'), $clock);

		return new Gate($service, $this->vault, $policy, array());
	}

	private function request(Gate $gate, string $route = 'catalog/product', array $get = array(), array $post = array(), array $server = array()): ?array {
		$token = $this->session['user_token'];
		$request = array(
			'get'    => $get,
			'post'   => $post,
			'server' => array_merge(array('REQUEST_METHOD' => $post ? 'POST' : 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'phpunit'), $server)
		);
		$urls = array(
			'current'   => 'https://shop.test/admin/index.php?route=' . $route . '&user_token=' . $token,
			'logout'    => 'https://shop.test/admin/index.php?route=common/logout&user_token=' . $token,
			'setup'     => 'https://shop.test/admin/index.php?route=common/dashboard&admin_2fa=setup&user_token=' . $token,
			'dashboard' => 'https://shop.test/admin/index.php?route=common/dashboard&user_token=' . $token
		);

		return $gate->handle($route, array('id' => 7, 'username' => 'admin', 'token' => $token), $request, $this->session, $urls);
	}

	private function post(Gate $gate, string $action, string $code, array $get = array(), array $extra = array()): ?array {
		return $this->request($gate, 'catalog/product', $get, array_merge(array('admin_2fa_action' => $action, 'admin_2fa_nonce' => $this->session['admin_2fa_nonce'], 'admin_2fa_code' => $code), $extra));
	}

	private function code(string $secret, int $offset = 0): string {
		return Totp::code(Base32::decode($secret), Totp::timestep($this->now) + $offset);
	}

	/**
	 * Enrols user 7 through the self-service page and returns [secret, recovery codes].
	 */
	private function enrol(): array {
		$gate = $this->gate();
		$page = $this->request($gate, 'common/dashboard', array('admin_2fa' => 'setup'));
		$this->assertSame(1, preg_match('/id="admin-2fa-key">([A-Z2-7 ]+)</', $page['html'], $match));
		$secret = str_replace(' ', '', $match[1]);
		$done = $this->post($gate, 'enable', $this->code($secret), array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('Save your recovery codes', $done['html']);
		preg_match_all('/<li>([A-Z2-9]{5}-[A-Z2-9]{5})<\/li>/', $done['html'], $codes);

		return array($secret, $codes[1]);
	}

	private function newLogin(string $token): void {
		$this->session = array('user_token' => $token);
	}

	public function testOptionalPolicyPassesUnenrolledUsersWithoutRepeatedLookups(): void {
		$gate = $this->gate();

		$this->assertNull($this->request($gate));
		$this->assertSame(1, $this->store->reads);
		$this->assertNull($this->request($gate, 'sale/order'));
		$this->assertSame(1, $this->store->reads, 'the session marker avoids a second lookup');
	}

	public function testSelfServiceEnrolment(): void {
		list($secret, $codes) = $this->enrol();

		$this->assertCount(10, $codes);
		$this->assertSame(32, strlen($secret));
		$this->assertNull($this->request($this->gate()), 'the enrolling session counts as verified');
		$this->assertSame('enabled', $this->store->logs[0]['event']);
	}

	public function testEnrolmentPageShowsQrCodeAndKeepsTheSecretAcrossReloads(): void {
		$gate = $this->gate();
		$first = $this->request($gate, 'common/dashboard', array('admin_2fa' => 'setup'));
		$second = $this->request($gate, 'common/dashboard', array('admin_2fa' => 'setup'));

		$this->assertStringContainsString('<svg', $first['html']);
		$this->assertStringContainsString('otpauth://totp/Test%20Shop:admin', $first['html']);
		// Only the form token and the CSP nonce change between two loads; the secret and the QR code stay.
		$strip = '/name="admin_2fa_nonce" value="[^"]*"|nonce="[^"]*"/';
		$this->assertSame(preg_replace($strip, '', $first['html']), preg_replace($strip, '', $second['html']));
	}

	public function testEveryRouteIsBlockedUntilTheCodeIsEntered(): void {
		list($secret) = $this->enrol();
		$this->newLogin('token-two');
		$this->now += 60;
		$gate = $this->gate();

		foreach (array('common/dashboard', 'catalog/product', 'user/user', 'tool/upload') as $route) {
			$page = $this->request($gate, $route);
			$this->assertStringContainsString('Enter the 6-digit code', $page['html'], $route);
		}

		$wrong = $this->post($gate, 'verify', '000000');
		$this->assertStringContainsString('not valid', $wrong['html']);

		$ok = $this->post($gate, 'verify', $this->code($secret));
		$this->assertSame(array('redirect' => 'https://shop.test/admin/index.php?route=catalog/product&user_token=token-two'), $ok);
		$this->assertNull($this->request($gate, 'user/user'));
	}

	public function testOpenRoutesStayReachable(): void {
		$this->enrol();
		$this->newLogin('token-two');
		$gate = $this->gate();

		foreach (Gate::OPEN_ROUTES as $route) {
			$this->assertNull($this->request($gate, $route), $route);
		}
	}

	public function testAjaxGetsJsonInsteadOfAPage(): void {
		$this->enrol();
		$this->newLogin('token-two');
		$result = $this->request($this->gate(), 'catalog/product', array(), array(), array('HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'));

		$this->assertSame(401, $result['status']);
		$this->assertSame('Two-factor authentication required', $result['json']['error']);
		$this->assertSame('https://shop.test/admin/index.php?route=common/dashboard&user_token=token-two', $result['json']['redirect']);
	}

	public function testStringsAreLoadedOnlyWhenAPageIsRendered(): void {
		$this->enrol();
		$calls = 0;
		$loader = function () use (&$calls) {
			$calls++;

			return array('heading_challenge' => 'Zwei-Faktor', 'text_challenge' => 'Code eingeben');
		};
		$clock = function () {
			return $this->now;
		};
		$service = new Service($this->store, $this->vault, array(), $clock);

		$this->assertNull($this->request(new Gate($service, $this->vault, Gate::POLICY_OPTIONAL, $loader)), 'verified session');
		$this->assertSame(0, $calls);

		$this->newLogin('token-two');
		$page = $this->request(new Gate($service, $this->vault, Gate::POLICY_OPTIONAL, $loader));
		$this->assertSame(1, $calls);
		$this->assertStringContainsString('Zwei-Faktor', $page['html']);
		$this->assertStringContainsString('Recovery code', $page['html'], 'missing strings fall back to English');
	}

	public function testWithoutKeyFailsClosedOnlyWhereItMust(): void {
		$this->enrol();
		$request = array('get' => array(), 'post' => array(), 'server' => array('REQUEST_METHOD' => 'GET'));

		$this->assertNull(Gate::withoutKey('common/logout', 7, $this->store, Gate::POLICY_OPTIONAL, $request, array(), 'l'));
		$this->assertNull(Gate::withoutKey('catalog/product', 8, $this->store, Gate::POLICY_OPTIONAL, $request, array(), 'l'), 'no 2FA, optional');

		$page = Gate::withoutKey('catalog/product', 7, $this->store, Gate::POLICY_OPTIONAL, $request, array(), 'l');
		$this->assertSame(503, $page['status']);
		$this->assertStringContainsString('key file or database tables', $page['html']);

		$this->assertSame(503, Gate::withoutKey('catalog/product', 8, $this->store, Gate::POLICY_REQUIRED, $request, array(), 'l')['status']);

		$ajax = $request;
		$ajax['server']['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
		$this->assertArrayHasKey('json', Gate::withoutKey('catalog/product', 7, $this->store, Gate::POLICY_OPTIONAL, $ajax, array(), 'l'));
	}

	public function testRecoveryCodeSignsInOnce(): void {
		list(, $codes) = $this->enrol();
		$this->newLogin('token-two');
		$gate = $this->gate();
		$this->request($gate);

		$this->assertArrayHasKey('redirect', $this->post($gate, 'verify', $codes[0], array(), array('admin_2fa_recovery' => '1')));

		$this->newLogin('token-three');
		$this->request($gate);
		$again = $this->post($gate, 'verify', $codes[0], array(), array('admin_2fa_recovery' => '1'));
		$this->assertStringContainsString('not valid', $again['html']);
		$this->assertStringContainsString('<details open>', $again['html']);
	}

	public function testRequiredPolicyForcesEnrolment(): void {
		$page = $this->request($this->gate(Gate::POLICY_REQUIRED), 'sale/order');

		$this->assertStringContainsString('requires two-factor authentication for every administrator', $page['html']);
		$this->assertStringNotContainsString('Back to the dashboard', $page['html']);
	}

	public function testSwitchingToRequiredInvalidatesTheOptionalShortcut(): void {
		$this->assertNull($this->request($this->gate()));
		$this->assertArrayHasKey('html', $this->request($this->gate(Gate::POLICY_REQUIRED)));
	}

	public function testFormNonceIsChecked(): void {
		list($secret) = $this->enrol();
		$this->newLogin('token-two');
		$gate = $this->gate();
		$this->request($gate);
		$this->now += 60;

		$result = $this->request($gate, 'catalog/product', array(), array('admin_2fa_action' => 'verify', 'admin_2fa_nonce' => str_repeat('0', 32), 'admin_2fa_code' => $this->code($secret)));
		$this->assertStringContainsString('The form expired', $result['html']);
	}

	public function testForgedSessionMarkerIsIgnored(): void {
		$this->enrol();
		$this->newLogin('token-two');
		$this->session['admin_2fa_verified'] = hash('sha256', 'guess');

		$this->assertArrayHasKey('html', $this->request($this->gate()));
	}

	public function testLockoutIsShownAndLogged(): void {
		$this->enrol();
		$this->newLogin('token-two');
		$gate = $this->gate();
		$this->request($gate);

		for ($i = 0; $i < 5; $i++) {
			$page = $this->post($gate, 'verify', '000000');
		}

		$this->assertStringContainsString('Too many failed attempts. Try again in 15 minutes.', $page['html']);
		$events = array_column($this->store->logs, 'event');
		$this->assertSame(4, count(array_keys($events, 'login_fail')));
		$this->assertContains('locked', $events);
	}

	public function testManagePageRegeneratesAndDisables(): void {
		list($secret) = $this->enrol();
		$gate = $this->gate();
		$this->now += 30;

		$page = $this->request($gate, 'common/dashboard', array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('Recovery codes left: 10', $page['html']);

		$codes = $this->post($gate, 'regenerate', $this->code($secret), array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('Save your recovery codes', $codes['html']);

		$this->now += 30;
		$off = $this->post($gate, 'disable', $this->code($secret), array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('now off', $off['html']);
		$this->assertNull($this->store->find(7));
	}

	public function testLostPhoneIsMovedToANewOneWithARecoveryCode(): void {
		list($old, $codes) = $this->enrol();
		$gate = $this->gate(Gate::POLICY_REQUIRED);
		$this->now += 30;

		$wrong = $this->post($gate, 'move', '000000', array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('not valid', $wrong['html']);
		$this->assertStringContainsString('<details open>', $wrong['html']);

		$page = $this->post($gate, 'move', strtolower($codes[0]), array('admin_2fa' => 'setup'));
		$this->assertSame(1, preg_match('/id="admin-2fa-key">([A-Z2-7 ]+)</', $page['html'], $match));
		$new = str_replace(' ', '', $match[1]);
		$this->assertNotSame($old, $new);
		$this->assertStringContainsString('keep working until you confirm', $page['html']);
		$this->assertStringContainsString('Back to the dashboard', $page['html'], 'moving can be cancelled, even under the required policy');
		$this->assertSame(9, (new Service($this->store, $this->vault, array()))->recoveryLeft($this->store->find(7)), 'the recovery code is used up');

		$done = $this->post($gate, 'enable', $this->code($new), array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('Save your recovery codes', $done['html']);
		preg_match_all('/<li>([A-Z2-9]{5}-[A-Z2-9]{5})<\/li>/', $done['html'], $fresh);
		$this->assertCount(10, $fresh[1]);
		$this->assertContains('moved', array_column($this->store->logs, 'event'));
		$this->assertArrayNotHasKey('admin_2fa_move', $this->session);

		// Next sign-in: the old app and the old recovery codes are gone, the new app works.
		$this->newLogin('token-two');
		$this->now += 30;
		$this->assertStringContainsString('Enter the 6-digit code', $this->request($gate)['html']);
		$this->assertStringContainsString('not valid', $this->post($gate, 'verify', $this->code($old))['html']);
		$this->assertStringContainsString('not valid', $this->post($gate, 'verify', $codes[1])['html']);
		$this->assertSame(array('redirect' => 'https://shop.test/admin/index.php?route=catalog/product&user_token=token-two'), $this->post($gate, 'verify', $this->code($new)));
	}

	public function testMovingWithTheCurrentAppCodeKeepsTheOldAppUntilConfirmed(): void {
		list($old) = $this->enrol();
		$gate = $this->gate();
		$this->now += 30;

		$page = $this->post($gate, 'move', $this->code($old), array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('id="admin-2fa-key"', $page['html']);

		// The user walks away from the set-up page: the old app still signs in.
		$this->newLogin('token-two');
		$this->now += 30;
		$this->request($gate);
		$this->assertArrayHasKey('redirect', $this->post($gate, 'verify', $this->code($old)));
	}

	public function testANewSecretIsShownOnlyAfterTheMoveCheck(): void {
		list($secret) = $this->enrol();
		$gate = $this->gate();
		$this->now += 30;

		// A verified session alone (for example a stolen session cookie) cannot enrol a new phone.
		$page = $this->post($gate, 'enable', $this->code($secret), array('admin_2fa' => 'setup'));
		$this->assertStringNotContainsString('admin-2fa-key', $page['html']);
		$this->assertStringContainsString('Recovery codes left: 10', $page['html']);
		$this->assertSame('', $this->store->find(7)['pending_secret']);
	}

	public function testRecoveryCodesAreNotUsedUpWhereOnlyAnAppCodeCounts(): void {
		list(, $codes) = $this->enrol();
		$gate = $this->gate();

		$page = $this->post($gate, 'regenerate', $codes[0], array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('not valid', $page['html']);
		$this->assertStringContainsString('Recovery codes left: 10', $page['html']);
	}

	public function testRequiredPolicyCannotBeTurnedOffByTheUser(): void {
		list($secret) = $this->enrol();
		$gate = $this->gate(Gate::POLICY_REQUIRED);
		$this->now += 30;

		$page = $this->post($gate, 'disable', $this->code($secret), array('admin_2fa' => 'setup'));
		$this->assertStringContainsString('cannot be turned off', $page['html']);
		$this->assertNotNull($this->store->find(7));
	}

	public function testPagesEscapeTheUsername(): void {
		$gate = $this->gate();
		$token = $this->session['user_token'];
		$urls = array('current' => 'c', 'logout' => 'l', 'setup' => 's', 'dashboard' => 'd');
		$request = array('get' => array('admin_2fa' => 'setup'), 'post' => array(), 'server' => array('REQUEST_METHOD' => 'GET'));
		$page = $gate->handle('common/dashboard', array('id' => 9, 'username' => '<script>x</script>', 'token' => $token), $request, $this->session, $urls);

		$this->assertStringNotContainsString('<script>x</script>', $page['html']);
		$this->assertStringContainsString('&lt;script&gt;', $page['html']);
	}
}
