<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Storage on top of OpenCart's DB object (query/escape/countAffected), which is the same in 3.0 and 4.x.
 * Every value is an integer or a string this extension generated, and still goes through escape().
 */
final class Repository implements StoreInterface {
	/** @var object OpenCart DB */
	private $db;

	/** @var string */
	private $prefix;

	public function __construct($db, string $prefix) {
		$this->db = $db;
		$this->prefix = $prefix;
	}

	public function install(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . $this->prefix . "admin_2fa` (
			`user_id` int(11) NOT NULL,
			`secret` varchar(255) NOT NULL DEFAULT '',
			`pending_secret` varchar(255) NOT NULL DEFAULT '',
			`pending_since` int(11) NOT NULL DEFAULT 0,
			`enabled` tinyint(1) NOT NULL DEFAULT 0,
			`last_step` bigint(20) NOT NULL DEFAULT 0,
			`failed` int(11) NOT NULL DEFAULT 0,
			`locked_until` int(11) NOT NULL DEFAULT 0,
			`recovery` text NOT NULL,
			`date_enabled` datetime DEFAULT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`user_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . $this->prefix . "admin_2fa_log` (
			`log_id` int(11) NOT NULL AUTO_INCREMENT,
			`user_id` int(11) NOT NULL,
			`event` varchar(32) NOT NULL,
			`ip` varchar(45) NOT NULL,
			`user_agent` varchar(255) NOT NULL,
			`date_added` datetime NOT NULL,
			PRIMARY KEY (`log_id`),
			KEY `user_id` (`user_id`),
			KEY `date_added` (`date_added`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
	}

	public function uninstall(): void {
		$this->db->query("DROP TABLE IF EXISTS `" . $this->prefix . "admin_2fa`");
		$this->db->query("DROP TABLE IF EXISTS `" . $this->prefix . "admin_2fa_log`");
	}

	public function find(int $userId): ?array {
		$query = $this->db->query("SELECT * FROM `" . $this->prefix . "admin_2fa` WHERE `user_id` = '" . (int)$userId . "'");

		return $query->num_rows ? $query->row : null;
	}

	public function savePending(int $userId, string $blob, int $now): void {
		if ($this->find($userId)) {
			$this->db->query("UPDATE `" . $this->prefix . "admin_2fa` SET `pending_secret` = '" . $this->db->escape($blob) . "', `pending_since` = '" . (int)$now . "', `date_modified` = '" . $this->date($now) . "' WHERE `user_id` = '" . (int)$userId . "'");
		} else {
			$this->db->query("INSERT INTO `" . $this->prefix . "admin_2fa` (`user_id`, `secret`, `pending_secret`, `pending_since`, `enabled`, `last_step`, `failed`, `locked_until`, `recovery`, `date_modified`) VALUES ('" . (int)$userId . "', '', '" . $this->db->escape($blob) . "', '" . (int)$now . "', '0', '0', '0', '0', '', '" . $this->date($now) . "')");
		}
	}

	public function enable(int $userId, string $blob, int $step, string $recovery, int $now): void {
		$this->db->query("UPDATE `" . $this->prefix . "admin_2fa` SET `secret` = '" . $this->db->escape($blob) . "', `pending_secret` = '', `pending_since` = '0', `enabled` = '1', `last_step` = '" . (int)$step . "', `failed` = '0', `locked_until` = '0', `recovery` = '" . $this->db->escape($recovery) . "', `date_enabled` = '" . $this->date($now) . "', `date_modified` = '" . $this->date($now) . "' WHERE `user_id` = '" . (int)$userId . "'");
	}

	/**
	 * Records a used time step. The condition makes it atomic: of two requests with the same code, one wins.
	 */
	public function markUsed(int $userId, int $step, int $now): bool {
		$this->db->query("UPDATE `" . $this->prefix . "admin_2fa` SET `last_step` = '" . (int)$step . "', `failed` = '0', `date_modified` = '" . $this->date($now) . "' WHERE `user_id` = '" . (int)$userId . "' AND `last_step` < '" . (int)$step . "'");

		return $this->db->countAffected() === 1;
	}

	/**
	 * Compare-and-swap of the recovery list, so a code cannot be spent twice in parallel.
	 */
	public function replaceRecovery(int $userId, string $old, string $new, int $now): bool {
		$this->db->query("UPDATE `" . $this->prefix . "admin_2fa` SET `recovery` = '" . $this->db->escape($new) . "', `failed` = '0', `date_modified` = '" . $this->date($now) . "' WHERE `user_id` = '" . (int)$userId . "' AND `recovery` = '" . $this->db->escape($old) . "'");

		return $this->db->countAffected() === 1;
	}

	/**
	 * Counts a failed attempt; returns the lock end (unix time) when the limit is reached, otherwise 0.
	 */
	public function registerFailure(int $userId, int $maxAttempts, int $lockSeconds, int $now): int {
		$this->db->query("UPDATE `" . $this->prefix . "admin_2fa` SET `failed` = `failed` + 1 WHERE `user_id` = '" . (int)$userId . "'");
		$row = $this->find($userId);

		if ($row && (int)$row['failed'] >= $maxAttempts) {
			$until = $now + $lockSeconds;
			$this->db->query("UPDATE `" . $this->prefix . "admin_2fa` SET `failed` = '0', `locked_until` = '" . (int)$until . "' WHERE `user_id` = '" . (int)$userId . "'");

			return $until;
		}

		return 0;
	}

	public function delete(int $userId): void {
		$this->db->query("DELETE FROM `" . $this->prefix . "admin_2fa` WHERE `user_id` = '" . (int)$userId . "'");
	}

	public function log(int $userId, string $event, string $ip, string $userAgent, int $now): void {
		$this->db->query("INSERT INTO `" . $this->prefix . "admin_2fa_log` (`user_id`, `event`, `ip`, `user_agent`, `date_added`) VALUES ('" . (int)$userId . "', '" . $this->db->escape(substr($event, 0, 32)) . "', '" . $this->db->escape(substr($ip, 0, 45)) . "', '" . $this->db->escape(substr($userAgent, 0, 255)) . "', '" . $this->date($now) . "')");
	}

	public function pruneLog(int $days, int $now): void {
		$this->db->query("DELETE FROM `" . $this->prefix . "admin_2fa_log` WHERE `date_added` < '" . $this->date($now - $days * 86400) . "'");
	}

	public function recentLog(int $limit = 50): array {
		$query = $this->db->query("SELECT l.`log_id`, l.`user_id`, l.`event`, l.`ip`, l.`user_agent`, l.`date_added`, u.`username` FROM `" . $this->prefix . "admin_2fa_log` l LEFT JOIN `" . $this->prefix . "user` u ON (u.`user_id` = l.`user_id`) ORDER BY l.`log_id` DESC LIMIT " . max(1, min(500, $limit)));

		return $query->rows;
	}

	public function users(): array {
		$query = $this->db->query("SELECT u.`user_id`, u.`username`, u.`firstname`, u.`lastname`, u.`status`, t.`enabled`, t.`date_enabled`, t.`locked_until`, t.`recovery` FROM `" . $this->prefix . "user` u LEFT JOIN `" . $this->prefix . "admin_2fa` t ON (t.`user_id` = u.`user_id`) ORDER BY u.`username`");

		return $query->rows;
	}

	private function date(int $time): string {
		return gmdate('Y-m-d H:i:s', $time);
	}
}
