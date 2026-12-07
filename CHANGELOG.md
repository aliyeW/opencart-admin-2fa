# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-07

### Added

- Two-factor authentication for the admin panel of OpenCart 3.0.x, 4.0.2.x and 4.1.x, installed and configured
  entirely from the admin panel.
- Authenticator-app codes (TOTP, RFC 6238) with a QR code drawn on the server, a setup key and an `otpauth://` link.
- 10 single-use recovery codes with copy, download and print.
- *Optional* and *Required* policies; under *Required*, administrators without 2FA set it up right after signing in.
- *My 2FA* page for every administrator: new recovery codes, turning 2FA off, moving 2FA to a new phone.
- Lockout after repeated wrong codes, replay protection, clock tolerance setting.
- Reset of a colleague's 2FA and an activity log on the settings page.
- AES-256-GCM encryption of the secrets with a key file outside the database; recovery codes stored as HMACs.
- Strict Content-Security-Policy with nonces and other security headers on the 2FA pages.
- Fail-closed behaviour when the key file or the tables are missing, with a documented way back.
- Translations: English, Azerbaijani, Russian, Turkish.

[1.0.0]: https://github.com/aliyeW/opencart-admin-2fa/releases/tag/v1.0.0
