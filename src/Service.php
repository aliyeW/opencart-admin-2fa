<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Enrolment, verification, recovery codes and lockout. Framework-free; OpenCart reaches it through the adapters.
 */
final class Service {
	const PENDING_TTL = 1800;
	const LOG_RETENTION_DAYS = 180;

	/** @var StoreInterface */
	private $repository;

	/** @var Vault */
	private $vault;

	/** @var array */
	private $settings;

	/** @var callable */
	private $clock;

	/**
	 * @param array $settings window (0-2), attempts (3-20), lockout (minutes, 1-1440), issuer
	 */
	public function __construct(StoreInterface $repository, Vault $vault, array $settings, ?callable $clock = null) {
		$this->repository = $repository;
		$this->vault = $vault;
		$this->settings = array(
			'window'   => isset($settings['window']) ? max(0, min(2, (int)$settings['window'])) : 1,
			'attempts' => isset($settings['attempts']) ? max(3, min(20, (int)$settings['attempts'])) : 5,
			'lockout'  => isset($settings['lockout']) ? max(1, min(1440, (int)$settings['lockout'])) : 15,
			'issuer'   => isset($settings['issuer']) ? (string)$settings['issuer'] : 'OpenCart'
		);
		$this->clock = $clock ?: function () {
			return time();
		};
	}

	public function now(): int {
		return (int)call_user_func($this->clock);
	}

	public function settings(): array {
		return $this->settings;
	}

	public function find(int $userId): ?array {
		return $this->repository->find($userId);
	}

	public static function isEnabled(?array $row): bool {
		return $row !== null && (int)$row['enabled'] === 1;
	}

	public function recoveryLeft(?array $row): int {
		if (!$row || $row['recovery'] === '') {
			return 0;
		}

		$list = json_decode($row['recovery'], true);

		return is_array($list) ? count($list) : 0;
	}

	/**
	 * The secret for an enrolment in progress. It stays the same across page reloads for 30 minutes,
	 * so a refresh never invalidates an already scanned QR code.
	 */
	public function pendingSecret(int $userId, bool $renew = false): string {
		$row = $this->repository->find($userId);
		$now = $this->now();

		if (!$renew && $row && $row['pending_secret'] !== '' && $now - (int)$row['pending_since'] < self::PENDING_TTL) {
			return $this->vault->decrypt($row['pending_secret']);
		}

		$secret = Totp::generateSecret();
		$this->repository->savePending($userId, $this->vault->encrypt($secret), $now);

		return $secret;
	}

	public function otpauthUri(string $secret, string $account): string {
		return Totp::uri($secret, $account, $this->settings['issuer']);
	}

	/**
	 * Finishes enrolment with the first code from the app.
	 *
	 * @return string[]|null the new recovery codes (shown once), or null when the code is wrong or no enrolment is pending
	 */
	public function confirm(int $userId, string $code): ?array {
		$row = $this->repository->find($userId);
		$now = $this->now();

		if (!$row || $row['pending_secret'] === '' || $now - (int)$row['pending_since'] >= self::PENDING_TTL) {
			return null;
		}

		$secret = $this->vault->decrypt($row['pending_secret']);
		$step = Totp::verify(Base32::decode($secret), $code, $this->settings['window'], 0, $now);

		if ($step === null) {
			return null;
		}

		$codes = RecoveryCodes::generate();
		$this->repository->enable($userId, $this->vault->encrypt($secret), $step, $this->hashCodes($userId, $codes), $now);

		return $codes;
	}

	/**
	 * Checks a login attempt: a 6-digit code or a recovery code.
	 *
	 * @return array ok (bool), method ('totp'|'recovery'|null), locked_until (unix time, 0 when not locked),
	 *               just_locked (this attempt started the lock), codes_left (int)
	 */
	public function verify(int $userId, string $input): array {
		$row = $this->repository->find($userId);
		$now = $this->now();
		$result = array('ok' => false, 'method' => null, 'locked_until' => 0, 'just_locked' => false, 'codes_left' => $this->recoveryLeft($row));

		if (!self::isEnabled($row)) {
			return $result;
		}

		if ((int)$row['locked_until'] > $now) {
			$result['locked_until'] = (int)$row['locked_until'];

			return $result;
		}

		if (Totp::normalize($input) !== null) {
			$key = Base32::decode($this->vault->decrypt($row['secret']));
			$step = Totp::verify($key, $input, $this->settings['window'], (int)$row['last_step'], $now);

			if ($step !== null && $this->repository->markUsed($userId, $step, $now)) {
				$result['ok'] = true;
				$result['method'] = 'totp';

				return $result;
			}
		} elseif (($code = RecoveryCodes::normalize($input)) !== null) {
			$list = json_decode((string)$row['recovery'], true);
			$list = is_array($list) ? array_values($list) : array();
			$hash = $this->vault->mac('recovery|' . $userId . '|' . $code);
			$found = null;

			foreach ($list as $index => $stored) {
				if (is_string($stored) && hash_equals($stored, $hash)) {
					$found = $index;
				}
			}

			if ($found !== null) {
				unset($list[$found]);
				$list = array_values($list);

				if ($this->repository->replaceRecovery($userId, (string)$row['recovery'], json_encode($list), $now)) {
					$result['ok'] = true;
					$result['method'] = 'recovery';
					$result['codes_left'] = count($list);

					return $result;
				}
			}
		}

		$result['locked_until'] = $this->repository->registerFailure($userId, $this->settings['attempts'], $this->settings['lockout'] * 60, $now);
		$result['just_locked'] = $result['locked_until'] > 0;

		return $result;
	}

	/**
	 * Confirms an account action of a signed-in user with a current code from the app or, when $allowRecovery is
	 * set, with a recovery code (which is then used up). Wrong codes count towards the lockout as at sign-in. A
	 * recovery code sent where only an app code is accepted is refused without being used up.
	 */
	public function confirmAction(int $userId, string $code, bool $allowRecovery = false): bool {
		if (!$allowRecovery && Totp::normalize($code) === null) {
			return false;
		}

		return $this->verify($userId, $code)['ok'];
	}

	/**
	 * Starts moving 2FA to a new phone: after a valid app code or recovery code a new secret is prepared. The current
	 * secret and recovery codes keep working until confirm() succeeds with a code from the new app.
	 */
	public function startMove(int $userId, string $code): bool {
		if (!$this->confirmAction($userId, $code, true)) {
			return false;
		}

		$this->pendingSecret($userId, true);

		return true;
	}

	/**
	 * New recovery codes after a valid current code; the old ones stop working.
	 *
	 * @return string[]|null
	 */
	public function regenerateCodes(int $userId, string $code): ?array {
		if (!$this->confirmAction($userId, $code)) {
			return null;
		}

		$row = $this->repository->find($userId);
		$codes = RecoveryCodes::generate();

		if (!$row || !$this->repository->replaceRecovery($userId, (string)$row['recovery'], $this->hashCodes($userId, $codes), $this->now())) {
			return null;
		}

		return $codes;
	}

	/**
	 * Turns 2FA off for the signed-in user after a valid current code.
	 */
	public function disableWithCode(int $userId, string $code): bool {
		if (!$this->confirmAction($userId, $code)) {
			return false;
		}

		$this->repository->delete($userId);

		return true;
	}

	/**
	 * Administrator action: removes the user's 2FA (lost phone without recovery codes).
	 */
	public function reset(int $userId): void {
		$this->repository->delete($userId);
	}

	public function log(int $userId, string $event, string $ip, string $userAgent): void {
		$now = $this->now();
		$this->repository->log($userId, $event, $ip, $userAgent, $now);

		if (random_int(1, 100) === 1) {
			$this->repository->pruneLog(self::LOG_RETENTION_DAYS, $now);
		}
	}

	private function hashCodes(int $userId, array $codes): string {
		$hashes = array();

		foreach ($codes as $code) {
			$hashes[] = $this->vault->mac('recovery|' . $userId . '|' . RecoveryCodes::normalize($code));
		}

		return json_encode($hashes);
	}
}
