# Security policy

## Supported versions

| Version | Security fixes |
|---|---|
| 1.x | yes |

## Reporting a vulnerability

Please do **not** open a public issue for a security problem. Report it privately on GitHub instead:
open the repository's **Security** tab and click **Report a vulnerability**.

Please include:

- the Admin 2FA, OpenCart and PHP versions;
- what an attacker can do, and what they need for it (a password? a signed-in session? server access?);
- the steps to reproduce it on a test shop.

Never send real passwords, setup keys, recovery codes, key files or customer data. Reports are answered as soon as
possible, usually within a week. When a fix is released, the advisory credits the reporter unless they prefer
otherwise.

## Scope

In scope, for example:

- getting into the admin panel without the second step (bypass, replay, brute force beyond the lockout);
- reading TOTP secrets or recovery codes, or forging session markers;
- CSRF, XSS or open redirects on the 2FA pages or the settings page;
- weaknesses in the cryptography or in the handling of the key file.

Out of scope:

- attacks that need full control of the server or of the database and the key file together;
- vulnerabilities in OpenCart itself or in other extensions (please report those to their authors);
- real-time phishing of the password and the current code, which is a limit of TOTP in general
  ([docs/SECURITY-DESIGN.md](docs/SECURITY-DESIGN.md#what-it-does-not-protect-against)).
