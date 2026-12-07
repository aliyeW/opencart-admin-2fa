<?php
namespace Admin2fa\Tests;

use Admin2fa\StoreInterface;

/**
 * In-memory StoreInterface for unit tests. Counts reads so tests can prove the fast path never touches storage.
 */
final class MemoryStore implements StoreInterface {
	public $rows = array();
	public $logs = array();
	public $reads = 0;

	public function find(int $userId): ?array {
		$this->reads++;

		return isset($this->rows[$userId]) ? $this->rows[$userId] : null;
	}

	public function savePending(int $userId, string $blob, int $now): void {
		if (!isset($this->rows[$userId])) {
			$this->rows[$userId] = array('user_id' => $userId, 'secret' => '', 'enabled' => 0, 'last_step' => 0, 'failed' => 0, 'locked_until' => 0, 'recovery' => '', 'date_enabled' => null);
		}

		$this->rows[$userId]['pending_secret'] = $blob;
		$this->rows[$userId]['pending_since'] = $now;
	}

	public function enable(int $userId, string $blob, int $step, string $recovery, int $now): void {
		$this->rows[$userId] = array_merge($this->rows[$userId], array('secret' => $blob, 'pending_secret' => '', 'pending_since' => 0, 'enabled' => 1, 'last_step' => $step, 'failed' => 0, 'locked_until' => 0, 'recovery' => $recovery, 'date_enabled' => gmdate('Y-m-d H:i:s', $now)));
	}

	public function markUsed(int $userId, int $step, int $now): bool {
		if (!isset($this->rows[$userId]) || (int)$this->rows[$userId]['last_step'] >= $step) {
			return false;
		}

		$this->rows[$userId]['last_step'] = $step;
		$this->rows[$userId]['failed'] = 0;

		return true;
	}

	public function replaceRecovery(int $userId, string $old, string $new, int $now): bool {
		if (!isset($this->rows[$userId]) || $this->rows[$userId]['recovery'] !== $old) {
			return false;
		}

		$this->rows[$userId]['recovery'] = $new;
		$this->rows[$userId]['failed'] = 0;

		return true;
	}

	public function registerFailure(int $userId, int $maxAttempts, int $lockSeconds, int $now): int {
		if (!isset($this->rows[$userId])) {
			return 0;
		}

		$this->rows[$userId]['failed']++;

		if ($this->rows[$userId]['failed'] >= $maxAttempts) {
			$this->rows[$userId]['failed'] = 0;
			$this->rows[$userId]['locked_until'] = $now + $lockSeconds;

			return $now + $lockSeconds;
		}

		return 0;
	}

	public function delete(int $userId): void {
		unset($this->rows[$userId]);
	}

	public function log(int $userId, string $event, string $ip, string $userAgent, int $now): void {
		$this->logs[] = array('user_id' => $userId, 'event' => $event, 'ip' => $ip, 'time' => $now);
	}

	public function pruneLog(int $days, int $now): void {
	}
}
