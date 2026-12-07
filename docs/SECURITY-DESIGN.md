# Security design

This page explains what Admin 2FA protects against, how it works and where its limits are. To report a
vulnerability, see [SECURITY.md](../SECURITY.md).

## What it protects against

- **Stolen, guessed or reused admin passwords.** After OpenCart's password check, every admin page and every AJAX
  call stays closed until a valid code from the administrator's authenticator app (or a recovery code) is entered.
- **Brute force of the codes.** After a configurable number of wrong codes (5 by default) the account is locked
  for a configurable time (15 minutes by default). A 6-digit code has a million values; five guesses per lock
  period make guessing impractical.
- **Replay.** Each code works once. A code seen over someone's shoulder or in a log cannot be used again.
- **A leaked database.** Secrets are encrypted with a key that is not in the database, and recovery codes are only
  stored as keyed hashes.
- **Password reset by e-mail.** OpenCart's "forgotten password" flow changes the password, but the code is still
  required afterwards.

## What it does not protect against

- **Real-time phishing.** A fake login page that relays both the password and the current code to the real shop
  within 30 seconds defeats every TOTP system. Passkeys (WebAuthn) would; they are on the roadmap.
- **A stolen session.** Once signed in, the session is the key: someone who steals the session cookie (malware,
  an unencrypted connection, XSS in another extension) is inside without a code. Use HTTPS for the admin panel.
- **A compromised server.** Someone who can read both the files and the database can decrypt the secrets.
- **OpenCart's API.** API users (System → Users → API) authenticate with an API key, not with an admin login, and
  are not affected.
- **Lockout as a nuisance.** Someone who knows a password can lock that account by entering wrong codes. The
  account is not taken over, but the password is known to someone else and must be changed.

## How a request is checked

The extension registers one event, `admin/controller/*/before`. OpenCart fires it for the requested page after its
own start-up checks (signed in, permissions and, in OpenCart 4, the optional e-mail authorization). The first call
decides for the whole request; header, menu and footer, which the page loads afterwards, are not checked again.

| Situation | Result |
|---|---|
| Sign-in, sign-out, password reset, language switch, error pages, OpenCart 4's e-mail authorization | passes |
| Not signed in | passes (OpenCart shows its login page) |
| Session already verified with a code | passes, no database query |
| *Optional* policy, administrator without 2FA (checked once per session) | passes, no database query after the first request |
| AJAX request that still needs a code | HTTP 401 with JSON `{"error", "redirect"}` |
| Administrator with 2FA | code prompt, for any route, until a valid code is entered |
| *Required* policy, administrator without 2FA | set-up page, for any route, until 2FA is set up |

After a valid code the browser is redirected (POST/redirect/GET) to the page that was requested before the
prompt, query string included.

When the gate has to stop a request, it sends its own complete page and ends the script. It does not depend on
OpenCart honouring an event's return value, which differs between OpenCart versions.

## Codes

- **TOTP** as in RFC 6238: HMAC-SHA1, 6 digits, 30-second steps, 160-bit random secrets (`random_bytes`),
  shown as a QR code (drawn on the server as SVG), a Base32 setup key and an `otpauth://` link.
- **Clock tolerance:** the current step only, or ±1 or ±2 steps (setting). Every candidate is compared with
  `hash_equals` and the loop never stops early, so the timing does not reveal which step matched.
- **Replay:** the last used step is stored per account. A code is accepted only for a step greater than the stored
  one, and the update is a single conditional SQL statement (`... WHERE last_step < ?`), so two requests with the
  same code cannot both succeed.
- **Set-up:** a new secret is kept as *pending* (encrypted) for 30 minutes, so reloading the page keeps the same
  QR code. 2FA is switched on only after a valid code from the app.
- **Recovery codes:** 10 codes of 10 characters from a 32-character alphabet without look-alikes (no `0`, `O`, `1`,
  `I`), that is 50 bits of randomness each, shown as `XXXXX-XXXXX`. Input ignores case, spaces and dashes. Each is
  stored as `HMAC-SHA256(key, "recovery|user_id|CODE")`; using one removes it with a compare-and-swap update of the
  list, so a code cannot be used twice in parallel.
- **Lockout:** wrong codes (app or recovery) are counted per account. When the limit is reached, every code,
  recovery codes included, is refused until the lock ends. A correct code resets the counter. Code checks on
  *My 2FA* count the same way.

## Account changes

On *My 2FA* a signed-in administrator can get new recovery codes, turn 2FA off (only under the *Optional*
policy) or move 2FA to a new phone. Each action needs a fresh code, so a stolen session alone cannot change
anything:

- new recovery codes and turning 2FA off: a code from the app (a recovery code sent here is refused and **not**
  used up);
- moving to a new phone: a code from the app or a recovery code. Only after this check does the session get a new
  pending secret; the old secret and recovery codes stay valid until a code from the new app is confirmed.

An administrator with *modify* permission for the extension can reset the 2FA of another administrator (lost phone
and recovery codes). Every one of these actions is written to the log.

## Keys and storage

- **Master key:** 32 random bytes, Base64 in `<storage>/admin_2fa/secret.key.php`, created at installation with
  mode 0600 (written to a temporary file and renamed into place). The file starts with `<?php exit; ?>`, so a
  web server that executes it prints nothing. Reinstalling keeps an existing key; uninstalling deletes it.
- **Subkeys:** `HMAC-SHA256(master, "admin2fa/encrypt/v1")` for encryption and
  `HMAC-SHA256(master, "admin2fa/mac/v1")` for keyed hashes, so the two uses never share a key.
- **Secrets:** AES-256-GCM with a random 96-bit IV, a 128-bit tag and the associated data `admin2fa`, stored as
  `v1.` + Base64url(IV ‖ tag ‖ ciphertext). The version prefix leaves room for a future format.

What is stored:

| Where | What |
|---|---|
| `oc_admin_2fa` | per administrator: encrypted secret, encrypted pending secret and its age, on/off, last used step, failed attempts, lock end, recovery code hashes, dates |
| `oc_admin_2fa_log` | event, administrator id, IP address, user agent, date. Entries older than 180 days are deleted automatically. |
| `oc_setting` | the settings (`module_admin_2fa_*`) |
| OpenCart session | HMAC markers (`admin_2fa_verified`, `admin_2fa_none`, `admin_2fa_move`) and a CSRF token |
| key file | the master key |

The log holds IP addresses and browser names of administrators, which may be personal data where you operate.

## Sessions

A marker is `HMAC-SHA256(macKey, "session|kind|user_id|user_token")`. OpenCart creates a new `user_token` at every
login, so a marker never survives a new login and cannot be copied to another session or user. The "no 2FA"
marker also contains the policy, so switching to *Required* takes effect on the next click.

## The 2FA pages

- Plain HTML rendered by the extension, independent of the admin theme, with every value escaped
  (`htmlspecialchars`).
- `Content-Security-Policy: default-src 'none'; script-src 'nonce-…'; style-src 'nonce-…'; img-src data:;
  form-action 'self'; base-uri 'none'; frame-ancestors 'none'` with a fresh nonce per response. There are no
  inline event handlers or style attributes, and nothing is loaded from other hosts.
- `Cache-Control: no-store`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`,
  `Referrer-Policy: no-referrer`; `noindex` for robots.
- Every form carries a 128-bit CSRF token from the session, compared with `hash_equals` and replaced after each
  successful action.
- The setup key and the recovery codes are shown only on their own pages and are never written to the log.

## Failure behaviour

The gate fails closed:

- **Key file missing or unreadable:** administrators who use 2FA (and, under the *Required* policy, everyone) get
  an error page with a sign-out link instead of the admin panel. Under the *Optional* policy, administrators
  without 2FA can still sign in to repair the installation.
- **Tables missing or a database error:** requests that would need the database get the error page. Sessions that
  were verified before continue, because they need no database query.
- AJAX requests get HTTP 503 with a JSON error in both cases.
- Sign-in, sign-out, password reset and error pages always keep working, so the way back is never blocked.

The causes are written to OpenCart's error log (lines starting with `Admin 2FA:`). [RECOVERY.md](RECOVERY.md)
explains how to get back in.
