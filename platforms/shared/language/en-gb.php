<?php
// Admin 2FA (TOTP) - English
// Copyright 2026 aliyeW (https://github.com/aliyeW), GPL-3.0-or-later
// Heading
$_['heading_title']        = 'Admin 2FA (TOTP)';

// Text
$_['text_extension']       = 'Extensions';
$_['text_success']         = 'Success: Admin 2FA settings saved.';
$_['text_edit']            = 'Edit Admin 2FA';
$_['text_intro']           = 'Protect the admin panel with one-time codes from an authenticator app. Every administrator turns it on for their own account from the "Two-factor (2FA)" menu.';
$_['text_my_2fa']          = 'Set up 2FA for my account';
$_['text_policy_optional'] = 'Optional: each administrator decides';
$_['text_policy_required'] = 'Required for every administrator';
$_['text_window_0']        = 'Current 30-second code only';
$_['text_window_1']        = '±30 seconds (recommended)';
$_['text_window_2']        = '±60 seconds (phones with an inaccurate clock)';
$_['text_users']           = 'Administrators';
$_['text_log']             = 'Recent 2FA activity';
$_['text_on']              = 'On';
$_['text_off']             = 'Off';
$_['text_locked']          = 'Locked';
$_['text_you']             = 'you';
$_['text_reset_confirm']   = 'Remove 2FA for this administrator? They will sign in with the password alone, or set up 2FA again if the policy requires it.';
$_['text_reset_done']      = 'Success: 2FA was removed for the administrator.';
$_['text_key_missing']     = 'The encryption key file %s is missing. 2FA cannot be turned on until the extension is reinstalled with a writable storage directory.';

// Entry
$_['entry_status']         = 'Status';
$_['entry_policy']         = 'Policy';
$_['entry_issuer']         = 'Name in the app';
$_['entry_window']         = 'Clock tolerance';
$_['entry_attempts']       = 'Attempts before lockout';
$_['entry_lockout']        = 'Lockout (minutes)';

// Help
$_['help_policy']          = 'Required: administrators without 2FA must set it up right after signing in, before they can use the admin panel.';
$_['help_issuer']          = 'Shown in the authenticator app above the account name. Defaults to the store name.';
$_['help_window']          = 'How far the clock of the phone may be off.';

// Column
$_['column_user']          = 'Administrator';
$_['column_status']        = '2FA';
$_['column_since']         = 'Turned on';
$_['column_codes']         = 'Recovery codes left';
$_['column_action']        = 'Action';
$_['column_date']          = 'Date';
$_['column_event']         = 'Event';
$_['column_ip']            = 'IP';

// Button
$_['button_reset']         = 'Reset 2FA';

// Log events
$_['event_login_ok']          = 'Signed in with a code';
$_['event_login_recovery']    = 'Signed in with a recovery code';
$_['event_login_fail']        = 'Wrong code';
$_['event_locked']            = 'Locked after failed attempts';
$_['event_enabled']           = '2FA turned on';
$_['event_disabled']          = '2FA turned off';
$_['event_codes_regenerated'] = 'New recovery codes';
$_['event_reset_by_admin']    = '2FA reset by an administrator';
$_['event_moved']             = '2FA moved to a new device';

// Menu
$_['menu_2fa']             = 'Two-factor (2FA)';
$_['menu_account']         = 'My 2FA';
$_['menu_settings']        = 'Settings';

// Error
$_['error_permission']     = 'Warning: You do not have permission to modify Admin 2FA!';
$_['error_form']           = 'Warning: Please check the form carefully for errors!';
$_['error_issuer']         = 'The name must be 64 characters or fewer.';
$_['error_key_missing']    = 'Warning: the encryption key file is missing, so 2FA cannot be turned on. Reinstall the extension; the storage directory must be writable.';
$_['error_tables']         = 'Warning: the Admin 2FA tables are missing. Reinstall the extension.';

// Sign-in, setup and recovery pages
$_['heading_challenge']    = 'Two-factor authentication';
$_['text_challenge']       = 'Enter the 6-digit code from your authenticator app.';
$_['entry_code']           = 'Authentication code';
$_['button_verify']        = 'Verify';
$_['text_use_recovery']    = 'Lost your phone? Use a recovery code';
$_['entry_recovery']       = 'Recovery code';
$_['button_use_recovery']  = 'Sign in with recovery code';
$_['text_signed_in_as']    = 'Signed in as %s';
$_['text_logout']          = 'Sign out';
$_['error_code']           = 'That code is not valid. Check that the time on your phone is correct and try again.';
$_['error_locked']         = 'Too many failed attempts. Try again in %s minutes.';
$_['error_session']        = 'The form expired. Please try again.';
$_['error_key']            = 'Two-factor authentication cannot run on this server: its key file or database tables are missing or damaged. See the recovery guide in the extension documentation.';
$_['heading_setup']        = 'Set up two-factor authentication';
$_['text_setup_required']  = 'This store requires two-factor authentication for every administrator.';
$_['text_step_app']        = 'Install an authenticator app, for example Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden or Aegis.';
$_['text_step_scan']       = 'Scan the QR code with the app, or type the setup key.';
$_['text_step_confirm']    = 'Enter the 6-digit code the app shows.';
$_['text_setup_key']       = 'Setup key';
$_['text_open_app']        = 'Open in authenticator app';
$_['button_enable']        = 'Turn on 2FA';
$_['heading_codes']        = 'Save your recovery codes';
$_['text_codes']           = 'Each code works once. Keep them somewhere safe: they are the only way in if you lose your phone. They will not be shown again.';
$_['button_copy']          = 'Copy';
$_['button_download']      = 'Download';
$_['button_print']         = 'Print';
$_['text_copied']          = 'Copied';
$_['button_continue']      = 'I have saved them, continue';
$_['heading_manage']       = 'Two-factor authentication';
$_['text_status_on']       = '2FA is on for your account (since %s UTC).';
$_['text_codes_left']      = 'Recovery codes left: %s';
$_['text_required_policy'] = 'The store policy requires 2FA, so it cannot be turned off.';
$_['text_confirm_action']  = 'Confirm with a current code from your app';
$_['button_regenerate']    = 'Get new recovery codes';
$_['button_disable']       = 'Turn off 2FA';
$_['text_move']            = 'New phone? Move 2FA to another device';
$_['entry_move_code']      = 'A code from your current app, or a recovery code';
$_['button_move']          = 'Continue';
$_['text_move_note']       = 'Scan the new QR code with the app on your new phone. Your current app and recovery codes keep working until you confirm a code from the new app.';
$_['text_disabled_ok']     = 'Two-factor authentication is now off for your account.';
$_['text_status_off']      = 'Two-factor authentication is not set up for your account.';
$_['button_setup']         = 'Set up 2FA';
$_['text_back']            = 'Back to the dashboard';
$_['error_required']       = 'Two-factor authentication required';
$_['codes_file_title']     = 'Recovery codes';
