# Admin 2FA for OpenCart

**Two-factor authentication for the OpenCart admin panel.** After the normal password login, every administrator
also enters a 6-digit code from an authenticator app: Google Authenticator, Microsoft Authenticator, Authy,
1Password, Bitwarden, Aegis or any other app that supports TOTP (RFC 6238).

[![CI](https://github.com/aliyeW/opencart-admin-2fa/actions/workflows/ci.yml/badge.svg)](https://github.com/aliyeW/opencart-admin-2fa/actions/workflows/ci.yml)
[![License: GPL v3](https://img.shields.io/badge/license-GPL--3.0--or--later-blue.svg)](LICENSE)
![OpenCart 3.0 · 4.0 · 4.1](https://img.shields.io/badge/OpenCart-3.0%20%C2%B7%204.0%20%C2%B7%204.1-23a8e0.svg)
![PHP 7.1+](https://img.shields.io/badge/PHP-7.1%2B-777bb4.svg)

<p align="center">
  <img src="docs/images/challenge.png" width="420" alt="The sign-in step asks for the 6-digit code from the authenticator app">
  <img src="docs/images/setup.png" width="380" alt="Setting up 2FA: QR code, setup key and confirmation code">
</p>

Stolen, guessed or reused admin passwords are one of the most common ways into an online shop. With Admin 2FA a password
alone is no longer enough: the attacker also needs the administrator's phone.

## Features

- A second sign-in step after OpenCart's own login. Every admin page and every AJAX call stays closed until the code
  is entered.
- Works with any TOTP app: Google Authenticator, Microsoft Authenticator, Authy, 1Password, Bitwarden, Aegis…
- Each administrator sets it up for their own account with a QR code, the setup key or an `otpauth://` link. The QR
  code is generated on your server; the secret is never sent anywhere.
- 10 single-use recovery codes (copy, download, print), new ones on request.
- Moving to a new phone with a current code or a recovery code; the old app works until the new one is confirmed.
- Optional for each administrator, or required for everyone.
- Lockout after repeated wrong codes, and every code works only once.
- Administrators with the permission can reset the 2FA of a colleague who lost both phone and recovery codes.
- Activity log with date and IP address.
- Secrets encrypted with AES-256-GCM using a key file outside the database; recovery codes stored only as HMACs.
- Strict Content-Security-Policy, CSRF tokens and no caching on the 2FA pages.
- About 0.02 ms per admin request once signed in, without a database query ([benchmark](#performance)).
- No core file changes, no OCMOD, no external requests, no dependencies.
- English, Azerbaijani, Russian and Turkish; light and dark mode; works on phones.

<p align="center">
  <img src="docs/images/challenge-dark.png" width="460" alt="The sign-in step in dark mode">
  <img src="docs/images/challenge-mobile.png" width="230" alt="The sign-in step on a phone">
</p>

## Compatibility

| OpenCart | Package to install | Tested on |
|---|---|---|
| 4.1.x | `admin_2fa.ocmod.zip` | 4.1.0.4 |
| 4.0.2.x | `admin_2fa.ocmod.zip` | 4.0.2.3 |
| 3.0.x | `admin_2fa_oc3.ocmod.zip` | 3.0.5.1 |

- PHP 7.1 or newer with the `openssl` extension. (OpenCart 4 and the latest 3.0.x releases need PHP 8 anyway.)
  MySQL or MariaDB.
- The server clock has to be correct (NTP), because the codes depend on the time.
- Not supported: OpenCart 2.x and the early 4.0.0.x–4.0.1.x releases. See the [roadmap](#roadmap).

## Installation

Download the package for your OpenCart version from the
[latest release](https://github.com/aliyeW/opencart-admin-2fa/releases/latest).

### OpenCart 4.0.2.x and 4.1.x

1. **Extensions → Installer**: click **Upload** and choose `admin_2fa.ocmod.zip`.
   Do not rename the file: OpenCart 4 takes the extension code from the file name.
2. In the list below, click the green **Install** button next to *Admin 2FA (TOTP)*.
3. **Extensions → Extensions**, choose **Modules**, then click **Install** (green +) next to *Admin 2FA (TOTP)*.
4. Click **Edit** (pencil), switch **Status** on and click **Save**.

### OpenCart 3.0.x

1. **Extensions → Installer**: click **Upload** and choose `admin_2fa_oc3.ocmod.zip`.
   There is no need to refresh modifications.
2. **Extensions → Extensions**, choose **Modules**, then click **Install** (green +) next to *Admin 2FA (TOTP)*.
3. Click **Edit** (pencil), set **Status** to *Enabled* and click **Save**.

### Turn it on for your account

Every administrator does this once, for their own account:

1. Open **Two-factor (2FA) → My 2FA** in the left menu.
2. Scan the QR code with the authenticator app, or type the setup key.
3. Enter the 6-digit code the app shows and click **Turn on 2FA**.
4. Save the 10 recovery codes somewhere safe (password manager, printout). They are shown only once.

From now on, OpenCart asks for a code after the password. Manual installation (FTP), permissions for other user
groups, upgrading and removal are covered in [docs/INSTALL.md](docs/INSTALL.md).

<p align="center">
  <img src="docs/images/recovery-codes.png" width="400" alt="Ten single-use recovery codes with copy, download and print buttons">
  <img src="docs/images/manage.png" width="400" alt="My 2FA: new recovery codes, turning 2FA off, moving it to a new phone">
</p>

## Settings

**Two-factor (2FA) → Settings**, or **Extensions → Extensions → Modules → Admin 2FA (TOTP) → Edit**.

| Setting | Default | Meaning |
|---|---|---|
| Status | off | Switches the second sign-in step on or off for the whole admin panel. |
| Policy | Optional | *Optional*: each administrator decides. *Required*: every administrator must use 2FA; whoever has not set it up yet is taken to the set-up page right after signing in. |
| Name in the app | store name | Shown above the account name in the authenticator app. |
| Clock tolerance | ±30 seconds | Also accepts the previous and the next code, for phones whose clock is slightly off. Choose ±60 seconds if codes are often refused, or *Current 30-second code only* for the strictest check. |
| Attempts before lockout | 5 | Wrong codes in a row before the account is locked (3–20). |
| Lockout (minutes) | 15 | How long the lock lasts (1–1440). |

The same page lists every administrator with their 2FA status, the number of recovery codes left and a
**Reset 2FA** button, followed by the 30 most recent 2FA events.

<p align="center">
  <img src="docs/images/settings-opencart-4.png" width="820" alt="The settings page on OpenCart 4 with the administrator list and activity log">
</p>

## Lost phone?

- **You still have recovery codes:** on the sign-in step open *Lost your phone? Use a recovery code* and enter one.
  Then open **Two-factor (2FA) → My 2FA → New phone? Move 2FA to another device**, enter another recovery code and
  scan the new QR code with the app on your new phone.
- **No recovery codes left:** ask another administrator to click **Reset 2FA** next to your name in the settings.
- **You are the only administrator:** see [docs/RECOVERY.md](docs/RECOVERY.md). One SQL statement removes the 2FA
  of a single account or switches the extension off for the whole shop.

## Security design

- TOTP as in RFC 6238 (SHA-1, 6 digits, 30 seconds) with 160-bit secrets, checked in constant time. A used time
  step is stored atomically, so a code cannot be used twice, not even by two requests at the same moment.
- Secrets are encrypted with AES-256-GCM (random IV, authenticated). The 32-byte master key lives in
  `storage/admin_2fa/secret.key.php` (mode 0600; it begins with `<?php exit; ?>`, so it prints nothing even if
  the storage folder is reachable from the web).
- Recovery codes have 50 bits of randomness each, are stored as HMAC-SHA256 values bound to the user, and are
  used up with a compare-and-swap update.
- Session markers are HMACs bound to the user and to OpenCart's per-login `user_token`: a new login always needs a
  new code, and a marker cannot be forged or carried to another session.
- Changes on *My 2FA* need a fresh code: new recovery codes and turning 2FA off need a code from the app; moving
  to a new phone also accepts a recovery code.
- The 2FA pages are sent with a nonce-based Content-Security-Policy, CSRF tokens, `Cache-Control: no-store`,
  `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` and `Referrer-Policy: no-referrer`.
- It fails closed: if the key file is missing, administrators who use 2FA (and, under the required policy,
  everyone) get an error page instead of the admin panel; if the tables are missing, new sign-ins do. Recovery is
  described in [docs/RECOVERY.md](docs/RECOVERY.md).

Details and known limitations: [docs/SECURITY-DESIGN.md](docs/SECURITY-DESIGN.md). To report a vulnerability, see
[SECURITY.md](SECURITY.md).

## Performance

The check runs once per admin request, on the first controller. For a signed-in administrator it reads the key
file and compares one HMAC; it does not query the database. The QR encoder and the page templates are loaded only
when a 2FA page is shown, and the storefront is not touched at all.

```text
$ php tools/bench.php
PHP 8.3.37, 20000 verified admin requests: 21.1 microseconds each, 0 storage reads.
```

## FAQ

**Does it work with OpenCart 4's own "Two-factor Security" (e-mail code)?**
Yes. That setting (System → Settings → Server → Security) e-mails a code when an administrator signs in from a new
browser. If both are on, OpenCart's e-mail step comes first, then the authenticator code. Admin 2FA itself needs
no mail server.

**Does it protect customer accounts?**
No, it protects the admin panel only.

**Which authenticator app should I use?**
Any TOTP app works. Apps with an encrypted backup or sync (for example 1Password, Bitwarden, Aegis, Microsoft
Authenticator or Google Authenticator with backup turned on) make a lost phone less painful.

**What happens to signed-in administrators when I switch it on?**
Administrators without 2FA continue as before. Administrators who already set up 2FA are asked for a code on their
next click. Under the *required* policy, administrators without 2FA are taken to the set-up page.

**Does a password reset by e-mail get around it?**
No. After resetting the password, the administrator still has to enter the code.

**How do I add a language?**
Copy `platforms/shared/language/en-gb.php` to the OpenCart code of your language (for example `de-de.php`),
translate the values and build the packages; see [CONTRIBUTING.md](CONTRIBUTING.md). Pull requests with
translations are very welcome.

## Roadmap

- OpenCart 2.3 support
- WebAuthn / passkeys as a second method
- Trusted devices ("remember this browser for 30 days")
- E-mail notification on lockout

Ideas and votes are welcome in the issues.

## Development

```bash
composer install
composer test                      # unit tests, no database needed
php tools/build.php                # builds dist/admin_2fa_oc3.ocmod.zip and dist/admin_2fa.ocmod.zip
```

The framework-free core lives in `src/` and is shared by both OpenCart adapters in `platforms/`. Integration tests
run the real SQL against MySQL or MariaDB; see [CONTRIBUTING.md](CONTRIBUTING.md).

Release 1.0.0 was also tested end to end in a real browser (Playwright with Chromium) on OpenCart 3.0.5.1, 4.0.2.3
and 4.1.0.4: installation from the admin panel, enrolment, sign-in, replayed codes, recovery codes, lockout,
reset, the required policy, moving to a new phone, key loss and uninstall, about 100 checks per version. The list
of scenarios is in [docs/TESTING.md](docs/TESTING.md).

## License

Copyright © 2026 [aliyeW](https://github.com/aliyeW). Released under the [GPL-3.0-or-later](LICENSE), like
OpenCart itself: you may use, change and share it under the same license, keeping this copyright notice.

OpenCart is a trademark of its owners; this project is not affiliated with or endorsed by OpenCart Limited.

If Admin 2FA protects your shop, a ⭐ on GitHub helps other OpenCart users find it.
