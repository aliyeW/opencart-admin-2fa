<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Persistence used by the Service. Repository implements it on OpenCart's database; the tests use an in-memory store.
 */
interface StoreInterface {
	public function find(int $userId): ?array;

	public function savePending(int $userId, string $blob, int $now): void;

	public function enable(int $userId, string $blob, int $step, string $recovery, int $now): void;

	/** Atomic: true only for the first caller that records a step greater than the stored one. */
	public function markUsed(int $userId, int $step, int $now): bool;

	/** Compare-and-swap of the recovery list. */
	public function replaceRecovery(int $userId, string $old, string $new, int $now): bool;

	/** Returns the lock end (unix time) when the attempt limit is reached, otherwise 0. */
	public function registerFailure(int $userId, int $maxAttempts, int $lockSeconds, int $now): int;

	public function delete(int $userId): void;

	public function log(int $userId, string $event, string $ip, string $userAgent, int $now): void;

	public function pruneLog(int $days, int $now): void;
}
