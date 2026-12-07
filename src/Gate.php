<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * The second step after OpenCart's own password login.
 *
 * Runs on every admin request (an "admin/controller/* /before" event) and decides:
 * - verified session: continue, no database query;
 * - user with 2FA: show the code prompt and block every route until a valid code or recovery code;
 * - user without 2FA and the "required" policy: show the enrolment page and block every route until it is done;
 * - user without 2FA and the "optional" policy: continue (enrolment is offered on the self-service page).
 *
 * Session markers are HMACs bound to the user id and OpenCart's per-login user_token, so they cannot be forged and
 * a new login always needs a new code.
 */
final class Gate {
	/**
	 * Routes that must keep working before the second step (sign-in, sign-out, password reset, error pages,
	 * OpenCart 4's own e-mail "authorize" step and the language switcher).
	 */
	const OPEN_ROUTES = array(
		'common/login',
		'common/logout',
		'common/forgotten',
		'common/reset',
		'common/language',
		'common/authorize',
		'error/not_found',
		'error/permission'
	);

	const POLICY_OPTIONAL = 'optional';
	const POLICY_REQUIRED = 'required';

	/** @var Service */
	private $service;

	/** @var Vault */
	private $vault;

	/** @var string */
	private $policy;

	/** @var array|callable translated strings, or a function that loads them only when a page is rendered */
	private $strings;

	/** @var array|null the strings merged with the English defaults, once needed */
	private $resolved;

	/**
	 * @param array|callable $strings translated strings (see View::STRINGS) or a function returning them
	 */
	public function __construct(Service $service, Vault $vault, string $policy, $strings) {
		$this->service = $service;
		$this->vault = $vault;
		$this->policy = $policy === self::POLICY_REQUIRED ? self::POLICY_REQUIRED : self::POLICY_OPTIONAL;
		$this->strings = $strings;
	}

	/**
	 * @param array|callable $strings
	 */
	private static function resolveStrings($strings): array {
		if (!is_array($strings)) {
			$strings = is_callable($strings) ? call_user_func($strings) : array();
		}

		return array_merge(View::STRINGS, array_filter(is_array($strings) ? $strings : array(), 'is_string'));
	}

	private function strings(): array {
		if ($this->resolved === null) {
			$this->resolved = self::resolveStrings($this->strings);
		}

		return $this->resolved;
	}

	/**
	 * @param string $route   the main request route without a ".method" suffix
	 * @param array  $user    id, username, token (OpenCart's user_token)
	 * @param array  $request get, post, server
	 * @param array  $session OpenCart session data, by reference
	 * @param array  $urls    current (this page), logout, setup (self-service), dashboard
	 *
	 * @return array|null null to let OpenCart continue, otherwise one of
	 *                    ['redirect' => url], ['status' => int, 'html' => string, 'csp' => string], ['status' => int, 'json' => array]
	 */
	public function handle(string $route, array $user, array $request, array &$session, array $urls): ?array {
		if (in_array($route, self::OPEN_ROUTES, true)) {
			return null;
		}

		$userId = (int)$user['id'];
		$token = (string)$user['token'];

		if ($userId <= 0 || $token === '') {
			return null;
		}

		$mode = isset($request['get']['admin_2fa']) && $request['get']['admin_2fa'] === 'setup' ? 'setup' : '';
		$verified = $this->hasMarker($session, 'verified', $userId, $token);

		if ($verified && $mode === '') {
			return null;
		}

		if (!$verified && $mode === '' && $this->policy === self::POLICY_OPTIONAL && $this->hasMarker($session, 'none', $userId, $token)) {
			return null;
		}

		$row = $this->service->find($userId);
		$enabled = Service::isEnabled($row);

		if ($verified) {
			return $enabled ? $this->manage($userId, (string)$user['username'], $row, $request, $session, $urls) : $this->setup($userId, (string)$user['username'], $request, $session, $urls, false);
		}

		if (!$enabled && $this->policy === self::POLICY_OPTIONAL && $mode === '') {
			$this->setMarker($session, 'none', $userId, $token);

			return null;
		}

		if (self::isAjax($request)) {
			// An AJAX endpoint is not a page to come back to, so the browser is sent to the dashboard.
			return array('status' => 401, 'json' => array('error' => $this->strings()['error_required'], 'redirect' => $urls['dashboard']));
		}

		if ($enabled) {
			return $this->challenge($userId, (string)$user['username'], $request, $session, $urls);
		}

		return $this->setup($userId, (string)$user['username'], $request, $session, $urls, $this->policy === self::POLICY_REQUIRED);
	}

	private function challenge(int $userId, string $username, array $request, array &$session, array $urls): array {
		$error = '';
		$recoveryOpen = false;

		if ($this->isPost($request) && $this->postValue($request, 'admin_2fa_action') === 'verify') {
			$recoveryOpen = $this->postValue($request, 'admin_2fa_recovery') !== '';

			if (!$this->checkNonce($request, $session)) {
				$error = $this->strings()['error_session'];
			} else {
				$result = $this->service->verify($userId, $this->postValue($request, 'admin_2fa_code'));

				if ($result['ok']) {
					$this->setMarker($session, 'verified', $userId, (string)$this->tokenOf($session));
					$this->rotateNonce($session);
					$this->log($userId, $result['method'] === 'recovery' ? 'login_recovery' : 'login_ok', $request);

					// Post/redirect/get back to the page that was requested before the prompt.
					return array('redirect' => $urls['current']);
				}

				if ($result['locked_until'] > $this->service->now()) {
					$error = sprintf($this->strings()['error_locked'], max(1, (int)ceil(($result['locked_until'] - $this->service->now()) / 60)));

					if ($result['just_locked']) {
						$this->log($userId, 'locked', $request);
					}
				} else {
					$error = $this->strings()['error_code'];
					$this->log($userId, 'login_fail', $request);
				}
			}
		}

		return View::page(200, 'challenge', array(
			'username'      => $username,
			'action'        => $urls['current'],
			'nonce'         => $this->nonce($session),
			'error'         => $error,
			'recovery_open' => $recoveryOpen,
			'logout'        => $urls['logout']
		), $this->strings());
	}

	/**
	 * @param bool $moving the user already has 2FA and is moving it to a new phone (see manage())
	 */
	private function setup(int $userId, string $username, array $request, array &$session, array $urls, bool $required, bool $moving = false): array {
		$error = '';
		$action = $required ? $urls['current'] : $urls['setup'];

		if ($this->isPost($request) && $this->postValue($request, 'admin_2fa_action') === 'enable') {
			if (!$this->checkNonce($request, $session)) {
				$error = $this->strings()['error_session'];
			} else {
				$codes = $this->service->confirm($userId, $this->postValue($request, 'admin_2fa_code'));

				if ($codes !== null) {
					$this->setMarker($session, 'verified', $userId, (string)$this->tokenOf($session));
					unset($session['admin_2fa_move']);
					$this->rotateNonce($session);
					$this->log($userId, $moving ? 'moved' : 'enabled', $request);

					return $this->codesPage($codes, $urls['dashboard']);
				}

				$error = $this->strings()['error_code'];
			}
		}

		$secret = $this->service->pendingSecret($userId);
		$uri = $this->service->otpauthUri($secret, $username);

		return View::page(200, 'setup', array(
			'required' => $required,
			'moving'   => $moving,
			'qr'       => QrCode::svg($uri),
			'secret'   => $secret,
			'uri'      => $uri,
			'action'   => $action,
			'nonce'    => $this->nonce($session),
			'error'    => $error,
			'logout'   => $urls['logout'],
			'back'     => $required ? '' : $urls['dashboard'],
			'username' => $username
		), $this->strings());
	}

	private function manage(int $userId, string $username, array $row, array $request, array &$session, array $urls): array {
		$error = '';
		$action = '';
		$token = (string)$this->tokenOf($session);

		if ($this->isPost($request)) {
			$action = $this->postValue($request, 'admin_2fa_action');

			if (!$this->checkNonce($request, $session)) {
				$error = $this->strings()['error_session'];
			} elseif ($action === 'move') {
				// A lost or replaced phone: a current code or a recovery code opens the set-up page for the new app.
				if ($this->service->startMove($userId, $this->postValue($request, 'admin_2fa_code'))) {
					$this->setMarker($session, 'move', $userId, $token);
					$this->rotateNonce($session);

					return $this->setup($userId, $username, array(), $session, $urls, false, true);
				}

				$error = $this->strings()['error_code'];
			} elseif ($action === 'enable' && $this->hasMarker($session, 'move', $userId, $token)) {
				// Only a session that passed the check above may see and confirm a new secret.
				return $this->setup($userId, $username, $request, $session, $urls, false, true);
			} elseif ($action === 'regenerate') {
				$codes = $this->service->regenerateCodes($userId, $this->postValue($request, 'admin_2fa_code'));

				if ($codes !== null) {
					$this->rotateNonce($session);
					$this->log($userId, 'codes_regenerated', $request);

					return $this->codesPage($codes, $urls['setup']);
				}

				$error = $this->strings()['error_code'];
			} elseif ($action === 'disable' && $this->policy !== self::POLICY_REQUIRED) {
				if ($this->service->disableWithCode($userId, $this->postValue($request, 'admin_2fa_code'))) {
					$this->rotateNonce($session);
					$this->log($userId, 'disabled', $request);

					return View::page(200, 'notice', array(
						'heading'   => $this->strings()['heading_manage'],
						'message'   => $this->strings()['text_disabled_ok'],
						'kind'      => 'ok',
						'link'      => $urls['dashboard'],
						'link_text' => $this->strings()['text_back']
					), $this->strings());
				}

				$error = $this->strings()['error_code'];
			}

			$fresh = $this->service->find($userId);

			if ($fresh && (int)$fresh['locked_until'] > $this->service->now()) {
				$error = sprintf($this->strings()['error_locked'], max(1, (int)ceil(((int)$fresh['locked_until'] - $this->service->now()) / 60)));
			}
		}

		$fresh = $this->service->find($userId) ?: $row;

		return View::page(200, 'manage', array(
			'since'      => (string)$fresh['date_enabled'],
			'codes_left' => $this->service->recoveryLeft($fresh),
			'required'   => $this->policy === self::POLICY_REQUIRED,
			'action'     => $urls['setup'],
			'nonce'      => $this->nonce($session),
			'error'      => $error,
			'move_open'  => $action === 'move',
			'back'       => $urls['dashboard'],
			'username'   => $username
		), $this->strings());
	}

	private function codesPage(array $codes, string $continue): array {
		$settings = $this->service->settings();

		return View::page(200, 'codes', array(
			'codes'    => $codes,
			'continue' => $continue,
			'issuer'   => $settings['issuer']
		), $this->strings());
	}

	/**
	 * Used by the adapters when the key file is missing or unreadable. Administrators who use 2FA (their secrets
	 * cannot be read) and, with the "required" policy, every administrator get an error page: the gate fails
	 * closed. Administrators without 2FA under the "optional" policy continue, so they can still open the
	 * settings page and repair the installation.
	 *
	 * @param array|callable $strings
	 */
	public static function withoutKey(string $route, int $userId, StoreInterface $store, string $policy, array $request, $strings, string $logout): ?array {
		if (in_array($route, self::OPEN_ROUTES, true) || $userId <= 0) {
			return null;
		}

		if ($policy !== self::POLICY_REQUIRED && !Service::isEnabled($store->find($userId))) {
			return null;
		}

		return self::errorPage($request, $strings, $logout);
	}

	/**
	 * Fail-closed answer for a broken installation (missing key file or tables): an error page, or JSON for AJAX.
	 *
	 * @param array|callable $strings
	 */
	public static function errorPage(array $request, $strings, string $logout): array {
		$strings = self::resolveStrings($strings);

		if (self::isAjax($request)) {
			return array('status' => 503, 'json' => array('error' => $strings['error_key']));
		}

		return self::keyErrorPage($strings, $logout);
	}

	/**
	 * @param array|callable $strings
	 */
	public static function keyErrorPage($strings, string $logout): array {
		$strings = self::resolveStrings($strings);

		return View::page(503, 'notice', array(
			'heading'   => $strings['heading_challenge'],
			'message'   => $strings['error_key'],
			'kind'      => 'error',
			'link'      => $logout,
			'link_text' => $strings['text_logout']
		), $strings);
	}

	private function marker(string $kind, int $userId, string $token): string {
		$scope = $kind === 'none' ? $kind . '|' . $this->policy : $kind;

		return $this->vault->mac('session|' . $scope . '|' . $userId . '|' . $token);
	}

	private function hasMarker(array $session, string $kind, int $userId, string $token): bool {
		$key = 'admin_2fa_' . $kind;

		return isset($session[$key]) && is_string($session[$key]) && hash_equals($this->marker($kind, $userId, $token), $session[$key]);
	}

	private function setMarker(array &$session, string $kind, int $userId, string $token): void {
		if ($token !== '') {
			$session['admin_2fa_' . $kind] = $this->marker($kind, $userId, $token);
		}
	}

	private function tokenOf(array $session): string {
		return isset($session['user_token']) && is_string($session['user_token']) ? $session['user_token'] : '';
	}

	private function nonce(array &$session): string {
		if (!isset($session['admin_2fa_nonce']) || !is_string($session['admin_2fa_nonce']) || strlen($session['admin_2fa_nonce']) !== 32) {
			$session['admin_2fa_nonce'] = bin2hex(random_bytes(16));
		}

		return $session['admin_2fa_nonce'];
	}

	private function rotateNonce(array &$session): void {
		$session['admin_2fa_nonce'] = bin2hex(random_bytes(16));
	}

	private function checkNonce(array $request, array $session): bool {
		$sent = $this->postValue($request, 'admin_2fa_nonce');

		return $sent !== '' && isset($session['admin_2fa_nonce']) && is_string($session['admin_2fa_nonce']) && hash_equals($session['admin_2fa_nonce'], $sent);
	}

	private function postValue(array $request, string $key): string {
		return isset($request['post'][$key]) && is_string($request['post'][$key]) ? substr($request['post'][$key], 0, 64) : '';
	}

	private function isPost(array $request): bool {
		return isset($request['server']['REQUEST_METHOD']) && strtoupper((string)$request['server']['REQUEST_METHOD']) === 'POST';
	}

	private static function isAjax(array $request): bool {
		$server = isset($request['server']) && is_array($request['server']) ? $request['server'] : array();

		if (isset($server['HTTP_X_REQUESTED_WITH']) && strtolower((string)$server['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
			return true;
		}

		$accept = isset($server['HTTP_ACCEPT']) ? strtolower((string)$server['HTTP_ACCEPT']) : '';

		return strpos($accept, 'application/json') !== false && strpos($accept, 'text/html') === false;
	}

	private function log(int $userId, string $event, array $request): void {
		$ip = isset($request['server']['REMOTE_ADDR']) ? (string)$request['server']['REMOTE_ADDR'] : '';
		$agent = isset($request['server']['HTTP_USER_AGENT']) ? (string)$request['server']['HTTP_USER_AGENT'] : '';
		$this->service->log($userId, $event, $ip, $agent);
	}
}
