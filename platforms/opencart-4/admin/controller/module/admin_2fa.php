<?php
namespace Opencart\Admin\Controller\Extension\Admin2fa\Module;

/**
 * Admin 2FA (TOTP) for OpenCart 4.0.2.0 and newer
 *
 * Extensions > Extensions > Modules > Admin 2FA. The second sign-in step runs from an "admin/controller/* /before"
 * event, so no core file is changed.
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
class Admin2fa extends \Opencart\System\Engine\Controller {
	private const ROUTE = 'extension/admin_2fa/module/admin_2fa';

	/** the gate decides once per request, on the first controller: the requested page */
	private static bool $gateDone = false;

	private function core(): void {
		require_once DIR_EXTENSION . 'admin_2fa/system/library/admin2fa/autoload.php';
	}

	private function keyFile(): string {
		return DIR_STORAGE . 'admin_2fa/secret.key.php';
	}

	private function repository(): \Admin2fa\Repository {
		$this->core();

		return new \Admin2fa\Repository($this->db, DB_PREFIX);
	}

	/**
	 * OpenCart stores request data HTML-encoded; the core works with plain text and escapes its own output.
	 */
	private static function plain(mixed $value): string {
		return html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8');
	}

	/**
	 * English first, then the admin language: a language without a translation still shows readable text.
	 */
	private function loadLanguage(string $prefix = ''): void {
		$this->load->language(self::ROUTE, $prefix, 'en-gb');
		$this->load->language(self::ROUTE, $prefix);
	}

	private function serviceSettings(): array {
		$issuer = trim(self::plain($this->config->get('module_admin_2fa_issuer')));

		return [
			'window'   => $this->config->has('module_admin_2fa_window') ? (int)$this->config->get('module_admin_2fa_window') : 1,
			'attempts' => (int)$this->config->get('module_admin_2fa_attempts') ?: 5,
			'lockout'  => (int)$this->config->get('module_admin_2fa_lockout') ?: 15,
			'issuer'   => $issuer !== '' ? $issuer : trim(self::plain($this->config->get('config_name')))
		];
	}

	/**
	 * Strings for the stand-alone pages, loaded only when such a page is rendered.
	 */
	private function strings(): array {
		$this->loadLanguage('admin_2fa');
		$strings = [];

		foreach (array_keys(\Admin2fa\View::STRINGS) as $key) {
			$value = $this->language->get('admin_2fa_' . $key);

			if (is_string($value) && $value !== 'admin_2fa_' . $key) {
				$strings[$key] = $value;
			}
		}

		$code = (string)$this->language->get('code');
		$strings['lang'] = ($code !== '' && $code !== 'code') ? $code : 'en';
		$strings['dir'] = $this->language->get('direction') === 'rtl' ? 'rtl' : 'ltr';

		return $strings;
	}

	private function link(string $route, string $args = ''): string {
		return $this->url->link($route, $args, true);
	}

	public function index(): void {
		$this->loadLanguage();
		$this->document->setTitle($this->language->get('heading_title'));

		$token = $this->session->data['user_token'];

		$data['breadcrumbs'] = [
			['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $token)],
			['text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', 'user_token=' . $token . '&type=module')],
			['text' => $this->language->get('heading_title'), 'href' => $this->url->link(self::ROUTE, 'user_token=' . $token)]
		];

		$data['save'] = $this->url->link(self::ROUTE . '.save', 'user_token=' . $token);
		$data['reset'] = $this->url->link(self::ROUTE . '.reset', 'user_token=' . $token);
		$data['back'] = $this->url->link('marketplace/extension', 'user_token=' . $token . '&type=module');
		$data['setup'] = $this->url->link('common/dashboard', 'user_token=' . $token . '&admin_2fa=setup');

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$defaults = ['status' => 0, 'policy' => 'optional', 'issuer' => (string)$this->config->get('config_name'), 'window' => 1, 'attempts' => 5, 'lockout' => 15];

		foreach ($defaults as $field => $default) {
			$key = 'module_admin_2fa_' . $field;
			$data[$key] = $this->config->has($key) ? $this->config->get($key) : $default;
		}

		$data['key_ok'] = is_file($this->keyFile());
		$data['key_path'] = 'storage/admin_2fa/secret.key.php';
		$data['error_warning'] = '';
		$data['users'] = [];
		$data['logs'] = [];

		try {
			$repository = $this->repository();
			$now = time();

			foreach ($repository->users() as $user) {
				$recovery = $user['recovery'] ? json_decode($user['recovery'], true) : [];

				$data['users'][] = [
					'user_id'    => (int)$user['user_id'],
					'username'   => $user['username'],
					'name'       => trim($user['firstname'] . ' ' . $user['lastname']),
					'enabled'    => (int)$user['enabled'] === 1,
					'locked'     => (int)$user['locked_until'] > $now,
					'since'      => $user['date_enabled'] ? $user['date_enabled'] . ' UTC' : '',
					'codes_left' => is_array($recovery) ? count($recovery) : 0,
					'is_me'      => (int)$user['user_id'] === (int)$this->user->getId()
				];
			}

			foreach ($repository->recentLog(30) as $log) {
				$event = $this->language->get('event_' . $log['event']);

				$data['logs'][] = [
					'date'     => $log['date_added'] . ' UTC',
					'username' => $log['username'] ?: '#' . (int)$log['user_id'],
					'event'    => $event !== 'event_' . $log['event'] ? $event : $log['event'],
					'ip'       => $log['ip']
				];
			}
		} catch (\Exception $e) {
			$data['error_warning'] = $this->language->get('error_tables');
		}

		$data['user_token'] = $token;
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view(self::ROUTE, $data));
	}

	public function save(): void {
		$this->loadLanguage();

		$json = [];

		if ($this->request->server['REQUEST_METHOD'] != 'POST' || !$this->user->hasPermission('modify', self::ROUTE)) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$issuer = trim(self::plain($this->request->post['module_admin_2fa_issuer'] ?? ''));

		if (oc_strlen($issuer) > 64) {
			$json['error']['issuer'] = $this->language->get('error_issuer');
		}

		if (!empty($this->request->post['module_admin_2fa_status']) && !is_file($this->keyFile())) {
			$json['error']['warning'] = $this->language->get('error_key_missing');
		}

		if (isset($json['error']) && !isset($json['error']['warning'])) {
			$json['error']['warning'] = $this->language->get('error_form');
		}

		if (!$json) {
			$this->load->model('setting/setting');
			$this->model_setting_setting->editSetting('module_admin_2fa', $this->cleanSettings($this->request->post));

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Settings page action: removes the 2FA of an administrator who lost both the phone and the recovery codes.
	 * Works without the key file on purpose, because it is also the way back after the key file was lost.
	 */
	public function reset(): void {
		$this->loadLanguage();

		if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->user->hasPermission('modify', self::ROUTE) && isset($this->request->post['user_id'])) {
			$userId = (int)$this->request->post['user_id'];
			$repository = $this->repository();
			$repository->delete($userId);
			$repository->log($userId, 'reset_by_admin', (string)($this->request->server['REMOTE_ADDR'] ?? ''), (string)($this->request->server['HTTP_USER_AGENT'] ?? ''), time());
			$this->session->data['success'] = $this->language->get('text_reset_done');
		}

		$this->response->redirect($this->link(self::ROUTE, 'user_token=' . $this->session->data['user_token']));
	}

	/**
	 * Called by Extensions > Modules > Install. The extension starts switched off.
	 */
	public function install(): void {
		if (!$this->user->hasPermission('modify', 'extension/module')) {
			return;
		}

		$this->core();

		try {
			\Admin2fa\Vault::createFile($this->keyFile());
		} catch (\RuntimeException $e) {
			$this->log->write('Admin 2FA: ' . $e->getMessage());
		}

		$this->repository()->install();

		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('admin_2fa');

		$this->model_setting_event->addEvent([
			'code'        => 'admin_2fa',
			'description' => 'Admin 2FA: second sign-in step for the admin panel',
			'trigger'     => 'admin/controller/*/before',
			'action'      => self::ROUTE . '.gate',
			'status'      => true,
			'sort_order'  => 0
		]);

		$this->model_setting_event->addEvent([
			'code'        => 'admin_2fa',
			'description' => 'Admin 2FA: menu entry',
			'trigger'     => 'admin/view/common/column_left/before',
			'action'      => self::ROUTE . '.menu',
			'status'      => true,
			'sort_order'  => 0
		]);

		$this->load->model('setting/setting');
		$this->model_setting_setting->editSetting('module_admin_2fa', [
			'module_admin_2fa_status'   => 0,
			'module_admin_2fa_policy'   => 'optional',
			'module_admin_2fa_issuer'   => (string)$this->config->get('config_name'),
			'module_admin_2fa_window'   => 1,
			'module_admin_2fa_attempts' => 5,
			'module_admin_2fa_lockout'  => 15
		]);
	}

	/**
	 * Called by Extensions > Modules > Uninstall: removes the events, the tables (every enrolment) and the key file.
	 */
	public function uninstall(): void {
		if (!$this->user->hasPermission('modify', 'extension/module')) {
			return;
		}

		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('admin_2fa');
		$this->repository()->uninstall();

		if (is_file($this->keyFile())) {
			@unlink($this->keyFile());
		}
	}

	/**
	 * Event "admin/controller/* /before". When the request has to stop, the page is sent from here and the script
	 * ends; otherwise OpenCart continues normally. Works the same whether or not the OpenCart version lets a
	 * before-event replace the action.
	 */
	public function gate(string &$route = '', array &$args = []): void {
		if (self::$gateDone || $route === '') {
			return;
		}

		// OpenCart runs the requested page as the first controller and loads header, menu and footer as its
		// children, so one decision per request covers everything and keeps the cost to a single check.
		self::$gateDone = true;

		if (!$this->config->get('module_admin_2fa_status') || !$this->user->isLogged()) {
			return;
		}

		$this->core();

		// OpenCart 4.1 may point the route at an OCMOD override; the page is still the same.
		$page = str_starts_with($route, 'extension/ocmod/') ? substr($route, 16) : $route;
		$main = (string)preg_replace('/[.|][^\/]*$/', '', $page);
		$token = (string)($this->session->data['user_token'] ?? '');
		$logout = $this->link('common/logout', 'user_token=' . $token);
		$policy = (string)$this->config->get('module_admin_2fa_policy');
		$request = ['get' => $this->request->get, 'post' => $this->request->post, 'server' => $this->request->server];
		$strings = function (): array {
			return $this->strings();
		};

		try {
			$repository = $this->repository();

			try {
				$vault = \Admin2fa\Vault::fromFile($this->keyFile());
			} catch (\RuntimeException $e) {
				$this->log->write('Admin 2FA: ' . $e->getMessage());
				$result = \Admin2fa\Gate::withoutKey($main, (int)$this->user->getId(), $repository, $policy, $request, $strings, $logout);

				if ($result !== null) {
					$this->emit($result);
				}

				return;
			}

			$params = $this->request->get;
			unset($params['route'], $params['user_token'], $params['admin_2fa']);
			array_walk_recursive($params, function (&$value): void {
				$value = html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8');
			});

			$urls = [
				'current'   => $this->link($page, 'user_token=' . $token . ($params ? '&' . http_build_query($params) : '')),
				'logout'    => $logout,
				'setup'     => $this->link('common/dashboard', 'user_token=' . $token . '&admin_2fa=setup'),
				'dashboard' => $this->link('common/dashboard', 'user_token=' . $token)
			];

			$gate = new \Admin2fa\Gate(new \Admin2fa\Service($repository, $vault, $this->serviceSettings()), $vault, $policy, $strings);
			$user = ['id' => (int)$this->user->getId(), 'username' => self::plain($this->user->getUserName()), 'token' => $token];
			$result = $gate->handle($main, $user, $request, $this->session->data, $urls);
		} catch (\Throwable $e) {
			// Missing tables or another fault: fail closed, except for sign-in, sign-out and error pages.
			$this->log->write('Admin 2FA: ' . $e->getMessage());
			$result = in_array($main, \Admin2fa\Gate::OPEN_ROUTES, true) ? null : \Admin2fa\Gate::errorPage($request, $strings, $logout);
		}

		if ($result !== null) {
			$this->emit($result);
		}
	}

	/**
	 * Event "admin/view/common/column_left/before": adds the "Two-factor (2FA)" menu.
	 */
	public function menu(string &$route = '', array &$data = []): void {
		if (!$this->config->get('module_admin_2fa_status') || !isset($data['menus']) || !is_array($data['menus']) || empty($this->session->data['user_token'])) {
			return;
		}

		$this->loadLanguage('admin_2fa');
		$token = $this->session->data['user_token'];

		$children = [[
			'name'     => $this->language->get('admin_2fa_menu_account'),
			'href'     => $this->url->link('common/dashboard', 'user_token=' . $token . '&admin_2fa=setup'),
			'children' => []
		]];

		if ($this->user->hasPermission('access', self::ROUTE)) {
			$children[] = [
				'name'     => $this->language->get('admin_2fa_menu_settings'),
				'href'     => $this->url->link(self::ROUTE, 'user_token=' . $token),
				'children' => []
			];
		}

		$data['menus'][] = [
			'id'       => 'menu-admin-2fa',
			'icon'     => 'fa-solid fa-shield-halved',
			'name'     => $this->language->get('admin_2fa_menu_2fa'),
			'href'     => '',
			'children' => $children
		];
	}

	private function emit(array $result): void {
		if (isset($result['redirect'])) {
			$this->response->redirect($result['redirect']);
		}

		http_response_code((int)($result['status'] ?? 200));

		if (isset($result['json'])) {
			$this->response->addHeader('Content-Type: application/json; charset=utf-8');
			$body = (string)json_encode($result['json']);
		} else {
			$this->response->addHeader('Content-Type: text/html; charset=utf-8');
			$body = $result['html'];
		}

		$this->response->addHeader('Cache-Control: no-store, max-age=0');
		$this->response->addHeader('X-Frame-Options: DENY');
		$this->response->addHeader('X-Content-Type-Options: nosniff');
		$this->response->addHeader('Content-Security-Policy: ' . ($result['csp'] ?? "default-src 'none'; frame-ancestors 'none'"));
		$this->response->addHeader('Referrer-Policy: no-referrer');
		$this->response->setOutput($body);
		$this->response->output();

		exit();
	}

	private function cleanSettings(array $post): array {
		return [
			'module_admin_2fa_status'   => !empty($post['module_admin_2fa_status']) ? 1 : 0,
			'module_admin_2fa_policy'   => ($post['module_admin_2fa_policy'] ?? '') === 'required' ? 'required' : 'optional',
			'module_admin_2fa_issuer'   => trim((string)($post['module_admin_2fa_issuer'] ?? '')),
			'module_admin_2fa_window'   => max(0, min(2, (int)($post['module_admin_2fa_window'] ?? 1))),
			'module_admin_2fa_attempts' => max(3, min(20, (int)($post['module_admin_2fa_attempts'] ?? 5))),
			'module_admin_2fa_lockout'  => max(1, min(1440, (int)($post['module_admin_2fa_lockout'] ?? 15)))
		];
	}
}
