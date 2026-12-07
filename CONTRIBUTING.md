# Contributing

Thank you for helping! Translations, test reports from other OpenCart versions, bug reports and code are all
welcome.

## Reporting bugs and ideas

Open an issue with your Admin 2FA, OpenCart and PHP versions, the steps to reproduce and the error log lines
(System → Maintenance → Error Logs, and the PHP error log). Remove anything private first. Security problems go
through private reporting instead: see [SECURITY.md](SECURITY.md).

## Project layout

```text
src/                      framework-free core, namespace Admin2fa (PHP 7.1+, no dependencies)
  views/                  the stand-alone 2FA pages (challenge, set-up, recovery codes, My 2FA, notices)
platforms/opencart-3/     adapter for OpenCart 3.0.x (controller and Twig template)
platforms/opencart-4/     adapter for OpenCart 4.0.2+ (controller and Twig template)
platforms/shared/language one file per language, used by both adapters
tests/                    PHPUnit tests (unit tests need no database)
tools/build.php           builds the two installable packages into dist/
tools/bench.php           measures the cost of the check per admin request
docs/                     installation, recovery, security design, testing
```

The adapters stay thin: they translate between OpenCart (request, session, database, URLs, languages) and the
core. Behaviour belongs in `src/`, where it can be unit-tested once for every OpenCart version.

## Development

```bash
composer install
composer test            # unit tests
php tools/build.php      # dist/admin_2fa_oc3.ocmod.zip and dist/admin_2fa.ocmod.zip
```

Integration tests need MySQL or MariaDB; see [docs/TESTING.md](docs/TESTING.md).

Guidelines:

- `src/`, the OpenCart 3 adapter and the language files must run on PHP 7.1: no typed properties, arrow
  functions, `match`, `??=`, named arguments or `str_contains()`. The OpenCart 4 adapter may use PHP 8.0. The CI
  checks the syntax on every PHP version from 7.1 to 8.4.
- No runtime dependencies and no requests to other hosts.
- Tabs for indentation, as in OpenCart.
- Escape everything that is printed; keep the pages free of inline event handlers and `style` attributes (the
  Content-Security-Policy would block them, and a unit test checks for them).
- Add or update tests with every change of behaviour, and an entry in [CHANGELOG.md](CHANGELOG.md) for anything
  users notice.
- Never commit real shop data, credentials, secrets or personal data, not even in tests or screenshots.

## Translations

1. Copy `platforms/shared/language/en-gb.php` to `platforms/shared/language/<code>.php`, where `<code>` is the
   OpenCart language folder name, for example `de-de` or `fr-fr`.
2. Translate the values. Keep the keys, the `%s` placeholders and HTML-free text.
3. Run `composer test`: it checks that every language has exactly the English keys and placeholders.
4. Run `php tools/build.php`: both packages include every file in that folder.

Administrators whose admin language has no translation see English.

## Releasing

1. Set the new version in `src/autoload.php` (`ADMIN2FA_VERSION`) and add a section for it at the top of
   [CHANGELOG.md](CHANGELOG.md).
2. Commit, push and wait until the CI passes.
3. On GitHub, open **Releases → Draft a new release**, create the tag `v` + version (for example `v1.0.1`) and
   publish the release. The release workflow runs the tests, builds both packages and attaches them together with
   `SHA256SUMS.txt`. An empty release description is filled from CHANGELOG.md.

## Pull requests

- One topic per pull request, with a short explanation of what and why.
- `composer test` passes and, for anything visible, the change was tried on a test shop
  ([checklist](docs/TESTING.md#checking-a-change-by-hand)).
- Explain security-relevant changes (sessions, codes, keys, the gate's decisions) in the description, so they get
  the review they need.

By contributing you agree that your contribution is licensed under the GPL-3.0-or-later, like the rest of the
project.
