# Testing

## Automated tests

```bash
composer install
composer test                                   # unit tests, no database needed
vendor/bin/phpunit                              # unit + integration (integration is skipped without a database)
```

**Unit tests** (`tests/Unit`) run the framework-free core with an in-memory store:

- TOTP against the RFC 6238 test vectors, Base32, clock tolerance and replay;
- AES-256-GCM round trips, tampered and foreign ciphertexts, the key file format;
- recovery codes: format, normalisation, single use;
- the QR encoder: symbol structure and capacity table;
- enrolment, sign-in, lockout and unlock, new recovery codes, turning off, moving to a new phone;
- every decision of the gate: open routes, policies, AJAX answers, CSRF tokens, session markers bound to the
  login, key loss, translated and escaped pages;
- every page under its Content-Security-Policy (no inline handlers or style attributes, nonces on every script
  and style);
- every translation has exactly the keys and `%s` placeholders of the English file.

**Integration tests** (`tests/Integration`) run the repository's real SQL (table creation, the atomic replay check,
the compare-and-swap of recovery codes, lockout, log pruning) against MySQL or MariaDB. Point them at an empty
throwaway database; the tests create and drop their own tables:

```bash
docker run -d --name admin2fa-mysql -e MYSQL_ROOT_PASSWORD=secret -e MYSQL_DATABASE=admin2fa_test -p 3306:3306 mysql:8.4

ADMIN2FA_TEST_DB_HOST=127.0.0.1 ADMIN2FA_TEST_DB_PORT=3306 \
ADMIN2FA_TEST_DB_USER=root ADMIN2FA_TEST_DB_PASSWORD=secret ADMIN2FA_TEST_DB_NAME=admin2fa_test \
vendor/bin/phpunit --testsuite integration
```

`ADMIN2FA_TEST_DB_SOCKET` can be used instead of host and port. GitHub Actions runs the unit tests on PHP 7.1 to
8.4, the integration tests against MySQL 8.4, and builds both packages (`.github/workflows/ci.yml`).

## Browser tests of release 1.0.0

Release 1.0.0 was installed from the admin panel and used in a real browser (Playwright with Chromium) on fresh
OpenCart 3.0.5.1, 4.0.2.3 and 4.1.0.4 shops with PHP 8.3. Between the browser steps, the database, the key file and
the logs were checked directly. All checks passed: 99 on OpenCart 3.0.5.1, 100 each on 4.0.2.3 and 4.1.0.4. That
test harness runs in a private lab and is not part of this repository; the scenarios are listed below, so they can
be repeated by hand or automated.

1. **Install:** upload through Extensions → Installer, install the module, the settings page opens, the key file
   exists (mode 0600, starts with `<?php exit; ?>`), the extension starts switched off, no menu while off.
2. **Enrol:** switch on; *My 2FA* shows a QR code that decodes to the `otpauth://` link with a 32-character
   secret; a wrong confirmation code is refused and the secret stays; the right code shows 10 well-formed
   recovery codes; download and copy contain them. In the database: the secret is encrypted (`v1.` prefix, the
   plain secret is nowhere), 10 recovery hashes of 64 hex characters, no plain recovery code.
3. **Sign in:** after the password the prompt appears, also on deep links; AJAX calls get HTTP 401 JSON; the page
   sends the CSP with a nonce, `no-store`, `nosniff` and `DENY`; a wrong code is refused; the right code returns to
   the requested page with its query string; the same code is refused after signing in again (replay); a recovery
   code (lower case) signs in; a used recovery code is refused and the recovery form stays open; the prompt fits a
   390 px phone screen; dark mode.
4. **Lockout:** the configured number of wrong codes locks the account; a correct code is refused while locked;
   another administrator sees *Locked* and resets the 2FA; the user then signs in with the password only.
5. **Required policy:** every route leads to the set-up page and there is no way around it; after enrolment the
   administrator is in; a second administrator without 2FA must enrol first; *Turn off* is hidden; new recovery
   codes replace the old ones; back to *Optional*; turning off needs a valid code.
6. **Moving to a new phone:** sign in with a recovery code; a wrong code is refused; another recovery code opens
   the set-up page for the new phone; after confirming, the old app and the old recovery codes are refused and the
   new app signs in.
7. **Key loss:** with the key file moved away, administrators with 2FA get the error page, AJAX gets 503 JSON, an
   administrator without 2FA still gets in; with the file back, everything works again.
8. **Uninstall:** the module uninstall removes tables, events, settings and the key file; the password alone signs
   in; on OpenCart 4 the Installer removes the files; the storefront answers 200.
9. **Logs:** no PHP warnings or errors at any point; the OpenCart error log holds only the expected `Admin 2FA:`
   lines from the key-loss step.

## Checking a change by hand

For a pull request, a short pass on a test shop (never a live shop) of the OpenCart version you changed is enough:

- [ ] install, switch on, set up 2FA with a real authenticator app, save the recovery codes;
- [ ] sign out and in: wrong code refused, right code accepted, the same code refused after the next sign-in;
- [ ] sign in with a recovery code;
- [ ] the scenario your change is about;
- [ ] System → Maintenance → Error Logs and the PHP error log stay empty.
