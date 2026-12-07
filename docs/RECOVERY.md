# Getting back in

Pick the first situation that fits. The SQL statements assume the default table prefix `oc_`; if your
`config.php` sets another `DB_PREFIX`, use that instead. Run them in phpMyAdmin, your hosting panel or the `mysql`
client, on the shop's database.

- [Lost phone, recovery codes at hand](#lost-phone-recovery-codes-at-hand)
- [Lost phone and recovery codes, another administrator can help](#lost-phone-and-recovery-codes-another-administrator-can-help)
- [Locked after too many wrong codes](#locked-after-too-many-wrong-codes)
- [Every code is refused](#every-code-is-refused)
- [You are the only administrator and cannot get in](#you-are-the-only-administrator-and-cannot-get-in)
- [The key file is lost or damaged](#the-key-file-is-lost-or-damaged)
- [The tables are missing](#the-tables-are-missing)

## Lost phone, recovery codes at hand

1. Sign in with your password. On the code step, open **Lost your phone? Use a recovery code** and enter one of
   your recovery codes. Upper or lower case, spaces and the dash do not matter. Each code works once.
2. Open **Two-factor (2FA) → My 2FA → New phone? Move 2FA to another device** and enter another recovery code.
3. Scan the new QR code with the app on the new phone and enter the code it shows.
4. Save the 10 new recovery codes. The old phone and the old recovery codes stop working.

## Lost phone and recovery codes, another administrator can help

An administrator with *modify* permission for the extension opens **Two-factor (2FA) → Settings** and clicks
**Reset 2FA** next to your name. Your 2FA is removed: you sign in with your password and set up 2FA again under
**My 2FA** (with the *Required* policy you are taken there automatically). The reset is recorded in the log.

## Locked after too many wrong codes

Wait until the lock ends (*Lockout (minutes)* in the settings; 15 minutes by default). While the account is
locked, every code is refused, recovery codes included.

Another administrator can end it at once with **Reset 2FA** (which also removes your 2FA, see above). With database
access, this ends the lock and keeps your 2FA:

```sql
-- Find your user_id first:
SELECT user_id, username FROM oc_user;

UPDATE oc_admin_2fa SET failed = 0, locked_until = 0 WHERE user_id = 1;
```

If you did not cause the wrong codes yourself, someone else knows your password: change it.

## Every code is refused

Codes depend on the time. Check that the phone sets its date and time automatically, and that the server clock is
right (`date -u` on the server, compared with [time.is](https://time.is/UTC)). An administrator can set
*Clock tolerance* to ±60 seconds in the settings. If the codes are still refused, use a recovery code and move 2FA
to the phone again, as described in the first section.

## You are the only administrator and cannot get in

**Remove the 2FA of your account** (you then sign in with your password and can set it up again):

```sql
SELECT user_id, username FROM oc_user;

DELETE FROM oc_admin_2fa WHERE user_id = 1;
```

Under the *Required* policy you are taken to the set-up page right after signing in, which is what you want if you
still have your phone. If you would rather turn the requirement off first:

```sql
UPDATE oc_setting SET value = 'optional' WHERE `key` = 'module_admin_2fa_policy';
```

**Or switch the extension off for everybody** (every administrator signs in with the password only, enrolments are
kept for later):

```sql
UPDATE oc_setting SET value = '0' WHERE `key` = 'module_admin_2fa_status';
```

Switch it back on in the settings once everything is sorted out.

## The key file is lost or damaged

Symptom: after the password, a page says *Two-factor authentication cannot run on this server: its key file or
database tables are missing or damaged.* The OpenCart error log has a line starting with `Admin 2FA:` that names
the problem.

The key file is `<storage>/admin_2fa/secret.key.php` (`<storage>` is `system/storage/` unless `DIR_STORAGE` in
`config.php` points elsewhere). Every stored secret is encrypted with it.

**If you have a backup of the file,** put it back in the same place, readable by PHP. Everything works again at
once.

**If not,** the stored secrets cannot be decrypted any more, and every administrator has to set up 2FA again:

1. If you cannot get into the admin panel, switch the extension off with the SQL statement above (status `0`).
   With the *Optional* policy, administrators who never set up 2FA can still sign in and can skip this step.
2. **Extensions → Extensions → Modules → Admin 2FA (TOTP) → Uninstall**, then **Install** again. This creates a new
   key file and empty tables.
3. Edit the module, switch **Status** on and save. Every administrator sets up 2FA again under **My 2FA**.

## The tables are missing

This happens when the database was restored from a backup made before the extension was installed. Administrators
who were already signed in can continue, but new sign-ins see the error page described above. Switch the extension
off with SQL if needed, then uninstall and install the module (steps 1–3 above). The tables are created again;
everyone sets up 2FA again.
