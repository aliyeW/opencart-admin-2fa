<?php
namespace Admin2fa\Tests\Unit;

use Admin2fa\Base32;
use Admin2fa\Service;
use Admin2fa\Tests\MemoryStore;
use Admin2fa\Totp;
use Admin2fa\Vault;
use PHPUnit\Framework\TestCase;

final class ServiceTest extends TestCase {
	/** @var MemoryStore */
	private $store;

	/** @var Service */
	private $service;

	/** @var int */
	private $now = 1700000000;

	protected function setUp(): void {
		$this->store = new MemoryStore();
		$clock = function () {
			return $this->now;
		};
		$this->service = new Service($this->store, new Vault(random_bytes(32)), array('window' => 1, 'attempts' => 5, 'lockout' => 15, 'issuer' => 'Test Shop'), $clock);
	}

	private function codeFor(string $secret, int $offsetSteps = 0): string {
		return Totp::code(Base32::decode($secret), Totp::timestep($this->now) + $offsetSteps);
	}

	private function enrol(int $userId = 7): array {
		$secret = $this->service->pendingSecret($userId);
		$codes = $this->service->confirm($userId, $this->codeFor($secret));
		$this->assertIsArray($codes);

		return array($secret, $codes);
	}

	public function testPendingSecretIsStableUntilItExpires(): void {
		$first = $this->service->pendingSecret(7);
		$this->assertSame($first, $this->service->pendingSecret(7));

		$this->now += Service::PENDING_TTL;
		$this->assertNotSame($first, $this->service->pendingSecret(7));
	}

	public function testSecretIsStoredEncrypted(): void {
		$secret = $this->service->pendingSecret(7);

		$this->assertStringNotContainsString($secret, json_encode($this->store->rows));
	}

	public function testConfirmEnablesAndReturnsTenRecoveryCodes(): void {
		list(, $codes) = $this->enrol();

		$this->assertCount(10, $codes);
		$this->assertTrue(Service::isEnabled($this->service->find(7)));
		$this->assertSame(10, $this->service->recoveryLeft($this->service->find(7)));
		$this->assertStringNotContainsString(str_replace('-', '', $codes[0]), $this->store->rows[7]['recovery']);
	}

	public function testConfirmRejectsWrongCode(): void {
		$this->service->pendingSecret(7);

		$this->assertNull($this->service->confirm(7, '000000'));
		$this->assertFalse(Service::isEnabled($this->service->find(7)));
	}

	public function testVerifyAcceptsCodeOnceAndBlocksReplay(): void {
		list($secret) = $this->enrol();
		$this->now += 30;
		$code = $this->codeFor($secret);

		$this->assertTrue($this->service->verify(7, $code)['ok']);
		$this->assertFalse($this->service->verify(7, $code)['ok'], 'the same code twice');
	}

	public function testEnrolmentCodeCannotBeReusedToSignIn(): void {
		list($secret) = $this->enrol();

		$this->assertFalse($this->service->verify(7, $this->codeFor($secret))['ok']);
	}

	public function testRecoveryCodeWorksOnce(): void {
		list(, $codes) = $this->enrol();

		$result = $this->service->verify(7, strtolower($codes[3]));
		$this->assertTrue($result['ok']);
		$this->assertSame('recovery', $result['method']);
		$this->assertSame(9, $result['codes_left']);
		$this->assertFalse($this->service->verify(7, $codes[3])['ok']);
	}

	public function testRecoveryCodesAreBoundToTheUser(): void {
		list(, $codes) = $this->enrol(7);
		$this->enrol(8);

		$this->assertFalse($this->service->verify(8, $codes[0])['ok']);
	}

	public function testLockoutAfterRepeatedFailures(): void {
		list($secret) = $this->enrol();

		for ($i = 1; $i < 5; $i++) {
			$result = $this->service->verify(7, '000000');
			$this->assertFalse($result['ok']);
			$this->assertSame(0, $result['locked_until']);
		}

		$result = $this->service->verify(7, '000000');
		$this->assertTrue($result['just_locked']);
		$this->assertSame($this->now + 900, $result['locked_until']);

		$this->now += 60;
		$locked = $this->service->verify(7, $this->codeFor($secret));
		$this->assertFalse($locked['ok'], 'a valid code is refused while locked');
		$this->assertFalse($locked['just_locked']);

		$this->now += 900;
		$this->assertTrue($this->service->verify(7, $this->codeFor($secret))['ok']);
	}

	public function testRegenerateRequiresValidCodeAndInvalidatesOldCodes(): void {
		list($secret, $old) = $this->enrol();
		$this->now += 30;

		$this->assertNull($this->service->regenerateCodes(7, '000000'));
		$new = $this->service->regenerateCodes(7, $this->codeFor($secret));

		$this->assertCount(10, $new);
		$this->assertFalse($this->service->verify(7, $old[0])['ok']);
		$this->assertTrue($this->service->verify(7, $new[0])['ok']);
	}

	public function testDisableWithCode(): void {
		list($secret) = $this->enrol();
		$this->now += 30;

		$this->assertFalse($this->service->disableWithCode(7, '000000'));
		$this->assertTrue($this->service->disableWithCode(7, $this->codeFor($secret)));
		$this->assertNull($this->service->find(7));
	}

	public function testSettingsAreClamped(): void {
		$service = new Service($this->store, new Vault(random_bytes(32)), array('window' => 9, 'attempts' => 1, 'lockout' => 0));

		$this->assertSame(array('window' => 2, 'attempts' => 3, 'lockout' => 1, 'issuer' => 'OpenCart'), $service->settings());
	}
}
