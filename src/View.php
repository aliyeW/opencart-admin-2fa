<?php
/**
 * Admin 2FA for OpenCart
 *
 * @copyright 2026 aliyeW (https://github.com/aliyeW)
 * @license   GPL-3.0-or-later
 */
namespace Admin2fa;

/**
 * Renders the challenge, setup and recovery-code pages. They are self-contained (inline CSS, a few lines of
 * optional JavaScript, no external requests), so they load fast and look the same on OpenCart 3 and 4.
 */
final class View {
	/**
	 * English defaults; the adapters pass the translated strings from the OpenCart language files.
	 */
	const STRINGS = array(
		'lang'                 => 'en',
		'dir'                  => 'ltr',
		'heading_challenge'    => 'Two-factor authentication',
		'text_challenge'       => 'Enter the 6-digit code from your authenticator app.',
		'entry_code'           => 'Authentication code',
		'button_verify'        => 'Verify',
		'text_use_recovery'    => 'Lost your phone? Use a recovery code',
		'entry_recovery'       => 'Recovery code',
		'button_use_recovery'  => 'Sign in with recovery code',
		'text_signed_in_as'    => 'Signed in as %s',
		'text_logout'          => 'Sign out',
		'error_code'           => 'That code is not valid. Check that the time on your phone is correct and try again.',
		'error_locked'         => 'Too many failed attempts. Try again in %s minutes.',
		'error_session'        => 'The form expired. Please try again.',
		'error_key'            => 'Two-factor authentication cannot run on this server: its key file or database tables are missing or damaged. See the recovery guide in the extension documentation.',
		'heading_setup'        => 'Set up two-factor authentication',
		'text_setup_required'  => 'This store requires two-factor authentication for every administrator.',
		'text_step_app'        => 'Install an authenticator app, for example Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden or Aegis.',
		'text_step_scan'       => 'Scan the QR code with the app, or type the setup key.',
		'text_step_confirm'    => 'Enter the 6-digit code the app shows.',
		'text_setup_key'       => 'Setup key',
		'text_open_app'        => 'Open in authenticator app',
		'button_enable'        => 'Turn on 2FA',
		'heading_codes'        => 'Save your recovery codes',
		'text_codes'           => 'Each code works once. Keep them somewhere safe: they are the only way in if you lose your phone. They will not be shown again.',
		'button_copy'          => 'Copy',
		'button_download'      => 'Download',
		'button_print'         => 'Print',
		'text_copied'          => 'Copied',
		'button_continue'      => 'I have saved them, continue',
		'heading_manage'       => 'Two-factor authentication',
		'text_status_on'       => '2FA is on for your account (since %s UTC).',
		'text_codes_left'      => 'Recovery codes left: %s',
		'text_required_policy' => 'The store policy requires 2FA, so it cannot be turned off.',
		'text_confirm_action'  => 'Confirm with a current code from your app',
		'button_regenerate'    => 'Get new recovery codes',
		'button_disable'       => 'Turn off 2FA',
		'text_move'            => 'New phone? Move 2FA to another device',
		'entry_move_code'      => 'A code from your current app, or a recovery code',
		'button_move'          => 'Continue',
		'text_move_note'       => 'Scan the new QR code with the app on your new phone. Your current app and recovery codes keep working until you confirm a code from the new app.',
		'text_disabled_ok'     => 'Two-factor authentication is now off for your account.',
		'text_status_off'      => 'Two-factor authentication is not set up for your account.',
		'button_setup'         => 'Set up 2FA',
		'text_back'            => 'Back to the dashboard',
		'error_required'       => 'Two-factor authentication required',
		'codes_file_title'     => 'Recovery codes',
	);

	/**
	 * A complete page and its Content-Security-Policy. The inline style and script carry a fresh nonce, so the
	 * browser runs nothing else: no injected script, no inline event handler, no request to another host, and no
	 * form that posts elsewhere.
	 *
	 * @return array{status: int, html: string, csp: string}
	 */
	public static function page(int $status, string $template, array $vars, array $strings): array {
		$nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');

		return array('status' => $status, 'html' => self::render($template, $vars, $strings, $nonce), 'csp' => self::policy($nonce));
	}

	public static function policy(string $nonce): string {
		return "default-src 'none'; script-src 'nonce-" . $nonce . "'; style-src 'nonce-" . $nonce . "'; img-src data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'";
	}

	/**
	 * @param array  $vars     template variables; $t holds the strings
	 * @param string $cspNonce nonce of the inline style and script (see page())
	 */
	public static function render(string $template, array $vars, array $strings, string $cspNonce = ''): string {
		$file = __DIR__ . '/views/' . basename($template) . '.php';

		if (!is_file($file)) {
			throw new \RuntimeException('Missing view: ' . $template);
		}

		$t = array_merge(self::STRINGS, array_filter($strings, 'is_string'));
		$e = function ($value) {
			return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
		};

		extract($vars, EXTR_SKIP);
		ob_start();

		try {
			include $file;
		} finally {
			$content = (string)ob_get_clean();
		}

		ob_start();

		try {
			include __DIR__ . '/views/layout.php';
		} finally {
			$html = (string)ob_get_clean();
		}

		return $html;
	}
}
