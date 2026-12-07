<?php
/**
 * Admin 2FA (TOTP) for OpenCart 3.0.x
 *
 * Extensions > Extensions > Modules > Admin 2FA. The second sign-in step runs from an "admin/controller/* /before"
 * event, so no core file is changed.
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
class ControllerExtensionModuleAdmin2fa extends Controller {
	private $error = array();

	/** @var bool the gate decides once per request, on the first controller: the requested page */
	private static $gateDone = false;

	private function core() {
		require_once(DIR_SYSTEM . 'library/admin2fa/autoload.php');
	}

	private function keyFile() {
		return DIR_STORAGE . 'admin_2fa/secret.key.php';
	}

	private function repository() {
		$this->core();

		return new \Admin2fa\Repository($this->db, DB_PREFIX);
	}

	/**
	 * OpenCart stores request data HTML-encoded; the core works with plain text and escapes its own output.
	 */
	private static function plain($value) {
		return html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8');
	}

	private function serviceSettings() {
		$issuer = trim(self::plain($this->config->get('module_admin_2fa_issuer')));

		return array(
			'window'   => $this->config->has('module_admin_2fa_window') ? (int)$this->config->get('module_admin_2fa_window') : 1,
			'attempts' => (int)$this->config->get('module_admin_2fa_attempts') ?: 5,
			'lockout'  => (int)$this->config->get('module_admin_2fa_lockout') ?: 15,
			'issuer'   => $issuer !== '' ? $issuer : trim(self::plain($this->config->get('config_name')))
		);
	}

	/**
	 * Strings for the stand-alone pages. Loaded only when such a page is rendered, into a separate language object,
	 * so they cannot override the strings of the admin page being built.
	 */
	private function strings() {
		$this->load->language('extension/module/admin_2fa', 'admin_2fa');
		$language = $this->language->get('admin_2fa');
		$strings = array();

		if (is_object($language)) {
			foreach (array_keys(\Admin2fa\View::STRINGS) as $key) {
				$value = $language->get($key);

				if (is_string($value) && $value !== $key) {
					$strings[$key] = $value;
				}
			}
		}

		$code = (string)$this->language->get('code');
		$strings['lang'] = ($code !== '' && $code !== 'code') ? $code : 'en';
		$strings['dir'] = $this->language->get('direction') === 'rtl' ? 'rtl' : 'ltr';

		return $strings;
	}

	private function link($route, $args = '') {
		return str_replace('&amp;', '&', $this->url->link($route, $args, true));
	}

	public function index() {
		$this->load->language('extension/module/admin_2fa');
		$this->document->setTitle($this->language->get('heading_title'));
		$this->load->model('setting/setting');

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$this->model_setting_setting->editSetting('module_admin_2fa', $this->cleanSettings($this->request->post));
			$this->session->data['success'] = $this->language->get('text_success');
			$this->response->redirect($this->url->link('extension/module/admin_2fa', 'user_token=' . $this->session->data['user_token'], true));
		}

		$token = $this->session->data['user_token'];

		$data['breadcrumbs'] = array(
			array('text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $token, true)),
			array('text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', 'user_token=' . $token . '&type=module', true)),
			array('text' => $this->language->get('heading_title'), 'href' => $this->url->link('extension/module/admin_2fa', 'user_token=' . $token, true))
		);

		$data['action'] = $this->url->link('extension/module/admin_2fa', 'user_token=' . $token, true);
		$data['reset'] = $this->url->link('extension/module/admin_2fa/reset', 'user_token=' . $token, true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $token . '&type=module', true);
		$data['setup'] = $this->url->link('common/dashboard', 'user_token=' . $token . '&admin_2fa=setup', true);

		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';
		$data['error_issuer'] = isset($this->error['issuer']) ? $this->error['issuer'] : '';

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$defaults = array('status' => 0, 'policy' => 'optional', 'issuer' => (string)$this->config->get('config_name'), 'window' => 1, 'attempts' => 5, 'lockout' => 15);

		foreach ($defaults as $field => $default) {
			$key = 'module_admin_2fa_' . $field;

			if (isset($this->request->post[$key])) {
				$data[$key] = $this->request->post[$key];
			} elseif ($this->config->has($key)) {
				$data[$key] = $this->config->get($key);
			} else {
				$data[$key] = $default;
			}
		}

		$data['key_ok'] = is_file($this->keyFile());
		$data['key_path'] = 'storage/admin_2fa/secret.key.php';
		$data['users'] = array();
		$data['logs'] = array();

		try {
			$repository = $this->repository();
			$now = time();

			foreach ($repository->users() as $user) {
				$recovery = $user['recovery'] ? json_decode($user['recovery'], true) : array();

				$data['users'][] = array(
					'user_id'    => (int)$user['user_id'],
					'username'   => $user['username'],
					'name'       => trim($user['firstname'] . ' ' . $user['lastname']),
					'enabled'    => (int)$user['enabled'] === 1,
					'locked'     => (int)$user['locked_until'] > $now,
					'since'      => $user['date_enabled'] ? $user['date_enabled'] . ' UTC' : '',
					'codes_left' => is_array($recovery) ? count($recovery) : 0,
					'is_me'      => (int)$user['user_id'] === (int)$this->user->getId()
				);
			}

			foreach ($repository->recentLog(30) as $log) {
				$event = $this->language->get('event_' . $log['event']);

				$data['logs'][] = array(
					'date'     => $log['date_added'] . ' UTC',
					'username' => $log['username'] ? $log['username'] : '#' . (int)$log['user_id'],
					'event'    => $event !== 'event_' . $log['event'] ? $event : $log['event'],
					'ip'       => $log['ip']
				);
			}
		} catch (\Exception $e) {
			$data['error_warning'] = $this->language->get('error_tables');
		}

		$data['user_token'] = $token;
		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/module/admin_2fa', $data));
	}

	/**
	 * Settings page action: removes the 2FA of an administrator who lost both the phone and the recovery codes.
	 * Works without the key file on purpose, because it is also the way back after the key file was lost.
	 */
	public function reset() {
		$this->load->language('extension/module/admin_2fa');

		if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->user->hasPermission('modify', 'extension/module/admin_2fa') && isset($this->request->post['user_id'])) {
			$userId = (int)$this->request->post['user_id'];
			$repository = $this->repository();
			$repository->delete($userId);
			$repository->log($userId, 'reset_by_admin', (string)$this->request->server['REMOTE_ADDR'], isset($this->request->server['HTTP_USER_AGENT']) ? (string)$this->request->server['HTTP_USER_AGENT'] : '', time());
			$this->session->data['success'] = $this->language->get('text_reset_done');
		}

		$this->response->redirect($this->url->link('extension/module/admin_2fa', 'user_token=' . $this->session->data['user_token'], true));
	}

	/**
	 * Called by Extensions > Modules > Install. The extension starts switched off.
	 */
	public function install() {
		if (!$this->user->hasPermission('modify', 'extension/extension/module')) {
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
		$this->model_setting_event->addEvent('admin_2fa', 'admin/controller/*/before', 'extension/module/admin_2fa/gate');
		$this->model_setting_event->addEvent('admin_2fa', 'admin/view/common/column_left/before', 'extension/module/admin_2fa/menu');

		$this->load->model('setting/setting');
		$this->model_setting_setting->editSetting('module_admin_2fa', array(
			'module_admin_2fa_status'   => 0,
			'module_admin_2fa_policy'   => 'optional',
			'module_admin_2fa_issuer'   => (string)$this->config->get('config_name'),
			'module_admin_2fa_window'   => 1,
			'module_admin_2fa_attempts' => 5,
			'module_admin_2fa_lockout'  => 15
		));
	}

	/**
	 * Called by Extensions > Modules > Uninstall: removes the events, the tables (every enrolment) and the key file.
	 */
	public function uninstall() {
		if (!$this->user->hasPermission('modify', 'extension/extension/module')) {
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
	 * ends; otherwise OpenCart continues normally.
	 */
	public function gate(&$route, &$data) {
		if (self::$gateDone) {
			return null;
		}

		// OpenCart runs the requested page as the first controller and loads header, menu and footer as its
		// children, so one decision per request covers everything and keeps the cost to a single check.
		self::$gateDone = true;

		if (!$this->config->get('module_admin_2fa_status') || !$this->user->isLogged()) {
			return null;
		}

		$this->core();

		$main = (string)$route;
		$token = isset($this->session->data['user_token']) ? (string)$this->session->data['user_token'] : '';
		$logout = $this->link('common/logout', 'user_token=' . $token);
		$policy = (string)$this->config->get('module_admin_2fa_policy');
		$request = array('get' => $this->request->get, 'post' => $this->request->post, 'server' => $this->request->server);
		$strings = function () {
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

				return null;
			}

			$params = $this->request->get;
			unset($params['route'], $params['user_token'], $params['admin_2fa']);
			array_walk_recursive($params, function (&$value) {
				$value = html_entity_decode((string)$value, ENT_QUOTES, 'UTF-8');
			});

			$urls = array(
				'current'   => $this->link($main, 'user_token=' . $token . ($params ? '&' . http_build_query($params) : '')),
				'logout'    => $logout,
				'setup'     => $this->link('common/dashboard', 'user_token=' . $token . '&admin_2fa=setup'),
				'dashboard' => $this->link('common/dashboard', 'user_token=' . $token)
			);

			$gate = new \Admin2fa\Gate(new \Admin2fa\Service($repository, $vault, $this->serviceSettings()), $vault, $policy, $strings);
			$user = array('id' => (int)$this->user->getId(), 'username' => self::plain($this->user->getUserName()), 'token' => $token);
			$result = $gate->handle($main, $user, $request, $this->session->data, $urls);
		} catch (\Throwable $e) {
			// Missing tables or another fault: fail closed, except for sign-in, sign-out and error pages.
			$this->log->write('Admin 2FA: ' . $e->getMessage());
			$result = in_array($main, \Admin2fa\Gate::OPEN_ROUTES, true) ? null : \Admin2fa\Gate::errorPage($request, $strings, $logout);
		}

		if ($result !== null) {
			$this->emit($result);
		}

		return null;
	}

	/**
	 * Event "admin/view/common/column_left/before": adds the "Two-factor (2FA)" menu.
	 */
	public function menu(&$route, &$data) {
		if (!$this->config->get('module_admin_2fa_status') || !isset($data['menus']) || !is_array($data['menus']) || empty($this->session->data['user_token'])) {
			return null;
		}

		$this->load->language('extension/module/admin_2fa', 'admin_2fa_menu');
		$language = $this->language->get('admin_2fa_menu');

		if (!is_object($language)) {
			return null;
		}

		$token = $this->session->data['user_token'];

		$children = array(array(
			'name'     => $language->get('menu_account'),
			'href'     => $this->url->link('common/dashboard', 'user_token=' . $token . '&admin_2fa=setup', true),
			'children' => array()
		));

		if ($this->user->hasPermission('access', 'extension/module/admin_2fa')) {
			$children[] = array(
				'name'     => $language->get('menu_settings'),
				'href'     => $this->url->link('extension/module/admin_2fa', 'user_token=' . $token, true),
				'children' => array()
			);
		}

		$data['menus'][] = array(
			'id'       => 'menu-admin-2fa',
			'icon'     => 'fa-shield',
			'name'     => $language->get('menu_2fa'),
			'href'     => '',
			'children' => $children
		);

		return null;
	}

	private function emit(array $result) {
		if (isset($result['redirect'])) {
			$this->response->redirect($result['redirect']);
		}

		http_response_code(isset($result['status']) ? (int)$result['status'] : 200);

		if (isset($result['json'])) {
			$this->response->addHeader('Content-Type: application/json; charset=utf-8');
			$body = json_encode($result['json']);
		} else {
			$this->response->addHeader('Content-Type: text/html; charset=utf-8');
			$body = $result['html'];
		}

		$this->response->addHeader('Cache-Control: no-store, max-age=0');
		$this->response->addHeader('X-Frame-Options: DENY');
		$this->response->addHeader('X-Content-Type-Options: nosniff');
		$this->response->addHeader('Content-Security-Policy: ' . (isset($result['csp']) ? $result['csp'] : "default-src 'none'; frame-ancestors 'none'"));
		$this->response->addHeader('Referrer-Policy: no-referrer');
		$this->response->setOutput($body);
		$this->response->output();

		exit();
	}

	private function cleanSettings(array $post) {
		return array(
			'module_admin_2fa_status'   => !empty($post['module_admin_2fa_status']) ? 1 : 0,
			'module_admin_2fa_policy'   => isset($post['module_admin_2fa_policy']) && $post['module_admin_2fa_policy'] === 'required' ? 'required' : 'optional',
			'module_admin_2fa_issuer'   => isset($post['module_admin_2fa_issuer']) ? trim((string)$post['module_admin_2fa_issuer']) : '',
			'module_admin_2fa_window'   => isset($post['module_admin_2fa_window']) ? max(0, min(2, (int)$post['module_admin_2fa_window'])) : 1,
			'module_admin_2fa_attempts' => isset($post['module_admin_2fa_attempts']) ? max(3, min(20, (int)$post['module_admin_2fa_attempts'])) : 5,
			'module_admin_2fa_lockout'  => isset($post['module_admin_2fa_lockout']) ? max(1, min(1440, (int)$post['module_admin_2fa_lockout'])) : 15
		);
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/module/admin_2fa')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		$issuer = isset($this->request->post['module_admin_2fa_issuer']) ? trim(self::plain($this->request->post['module_admin_2fa_issuer'])) : '';

		if (utf8_strlen($issuer) > 64) {
			$this->error['issuer'] = $this->language->get('error_issuer');
		}

		if (!empty($this->request->post['module_admin_2fa_status']) && !is_file($this->keyFile())) {
			$this->error['warning'] = $this->language->get('error_key_missing');
		}

		if ($this->error && !isset($this->error['warning'])) {
			$this->error['warning'] = $this->language->get('error_form');
		}

		return !$this->error;
	}
}
