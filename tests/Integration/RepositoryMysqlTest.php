<?php
namespace Admin2fa\Tests\Integration;

use Admin2fa\Repository;
use PHPUnit\Framework\TestCase;

/**
 * Runs the real SQL against MySQL/MariaDB. Configure with environment variables:
 * ADMIN2FA_TEST_DB_HOST (or ADMIN2FA_TEST_DB_SOCKET), ADMIN2FA_TEST_DB_PORT, ADMIN2FA_TEST_DB_USER,
 * ADMIN2FA_TEST_DB_PASSWORD, ADMIN2FA_TEST_DB_NAME. Skipped when not configured.
 */
final class RepositoryMysqlTest extends TestCase {
	/** @var object */
	private static $db;

	/** @var Repository */
	private $repository;

	public static function setUpBeforeClass(): void {
		$name = getenv('ADMIN2FA_TEST_DB_NAME');

		if (!$name || !class_exists('mysqli')) {
			return;
		}

		self::$db = new class(getenv('ADMIN2FA_TEST_DB_HOST') ?: 'localhost', (string)getenv('ADMIN2FA_TEST_DB_USER'), (string)getenv('ADMIN2FA_TEST_DB_PASSWORD'), $name, (int)(getenv('ADMIN2FA_TEST_DB_PORT') ?: 3306), getenv('ADMIN2FA_TEST_DB_SOCKET') ?: null) {
			/** @var \mysqli */
			private $link;

			public function __construct(string $host, string $user, string $password, string $name, int $port, ?string $socket) {
				mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
				$this->link = new \mysqli($host, $user, $password, $name, $port, $socket);
				$this->link->set_charset('utf8mb4');
			}

			// The same surface OpenCart's DB driver offers.
			public function query(string $sql) {
				$result = $this->link->query($sql);

				if ($result instanceof \mysqli_result) {
					$rows = $result->fetch_all(MYSQLI_ASSOC);
					$query = new \stdClass();
					$query->rows = $rows;
					$query->row = isset($rows[0]) ? $rows[0] : array();
					$query->num_rows = count($rows);

					return $query;
				}

				return true;
			}

			public function escape(string $value): string {
				return $this->link->real_escape_string($value);
			}

			public function countAffected(): int {
				return $this->link->affected_rows;
			}
		};

		self::$db->query("CREATE TABLE IF NOT EXISTS `itest_user` (`user_id` int(11) NOT NULL AUTO_INCREMENT, `username` varchar(20) NOT NULL, `firstname` varchar(32) NOT NULL, `lastname` varchar(32) NOT NULL, `status` tinyint(1) NOT NULL, PRIMARY KEY (`user_id`))");
	}

	protected function setUp(): void {
		if (!self::$db) {
			$this->markTestSkipped('Set ADMIN2FA_TEST_DB_* to run the MySQL integration tests.');
		}

		$this->repository = new Repository(self::$db, 'itest_');
		$this->repository->uninstall();
		$this->repository->install();
		self::$db->query("DELETE FROM `itest_user`");
		self::$db->query("INSERT INTO `itest_user` (`user_id`, `username`, `firstname`, `lastname`, `status`) VALUES (7, 'admin', 'Ada', 'Admin', 1), (8, 'editor', 'Ed', 'Itor', 1)");
	}

	public static function tearDownAfterClass(): void {
		if (self::$db) {
			(new Repository(self::$db, 'itest_'))->uninstall();
			self::$db->query("DROP TABLE IF EXISTS `itest_user`");
		}
	}

	public function testInstallIsIdempotent(): void {
		$this->repository->install();
		$this->assertNull($this->repository->find(7));
	}

	public function testEnrolmentLifecycle(): void {
		$this->repository->savePending(7, 'v1.pending', 1000);
		$this->repository->savePending(7, 'v1.pending2', 1001);
		$row = $this->repository->find(7);
		$this->assertSame('v1.pending2', $row['pending_secret']);
		$this->assertSame('0', (string)$row['enabled']);

		$this->repository->enable(7, 'v1.secret', 55, '["a","b"]', 1002);
		$row = $this->repository->find(7);
		$this->assertSame('1', (string)$row['enabled']);
		$this->assertSame('', $row['pending_secret']);
		$this->assertSame('55', (string)$row['last_step']);
		$this->assertSame('1970-01-01 00:16:42', $row['date_enabled']);
	}

	public function testMarkUsedIsAtomicAndMonotonic(): void {
		$this->repository->savePending(7, 'p', 1);
		$this->repository->enable(7, 's', 100, '[]', 1);

		$this->assertTrue($this->repository->markUsed(7, 101, 2));
		$this->assertFalse($this->repository->markUsed(7, 101, 2), 'replay of the same step');
		$this->assertFalse($this->repository->markUsed(7, 99, 2), 'older step');
	}

	public function testRecoveryCompareAndSwap(): void {
		$this->repository->savePending(7, 'p', 1);
		$this->repository->enable(7, 's', 1, '["x","y"]', 1);

		$this->assertTrue($this->repository->replaceRecovery(7, '["x","y"]', '["y"]', 2));
		$this->assertFalse($this->repository->replaceRecovery(7, '["x","y"]', '["y"]', 2), 'stale list');
	}

	public function testFailuresLockTheAccount(): void {
		$this->repository->savePending(7, 'p', 1);
		$this->repository->enable(7, 's', 1, '[]', 1);

		$this->assertSame(0, $this->repository->registerFailure(7, 3, 900, 5000));
		$this->assertSame(0, $this->repository->registerFailure(7, 3, 900, 5000));
		$this->assertSame(5900, $this->repository->registerFailure(7, 3, 900, 5000));
		$this->assertSame('5900', (string)$this->repository->find(7)['locked_until']);
	}

	public function testUsersLogAndDelete(): void {
		$this->repository->savePending(8, 'p', 1);
		$this->repository->enable(8, 's', 1, '[]', 1);
		$this->repository->log(8, 'login_ok', '203.0.113.5', str_repeat('A', 400), 86400 * 365);
		$this->repository->log(8, 'old', '203.0.113.5', 'ua', 1);

		$users = $this->repository->users();
		$this->assertSame(array('admin', 'editor'), array_column($users, 'username'));
		$this->assertNull($users[0]['enabled']);
		$this->assertSame('1', (string)$users[1]['enabled']);

		$this->repository->pruneLog(180, 86400 * 365);
		$log = $this->repository->recentLog(10);
		$this->assertCount(1, $log);
		$this->assertSame('editor', $log[0]['username']);
		$this->assertSame(255, strlen($log[0]['user_agent']));

		$this->repository->delete(8);
		$this->assertNull($this->repository->find(8));
	}
}
