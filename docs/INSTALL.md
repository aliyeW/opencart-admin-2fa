# Installing, upgrading and removing Admin 2FA

- [Before you start](#before-you-start)
- [OpenCart 4.0.2.x and 4.1.x](#opencart-402x-and-41x)
- [OpenCart 3.0.x](#opencart-30x)
- [Turning it on](#turning-it-on)
- [Permissions for other user groups](#permissions-for-other-user-groups)
- [Backups and moving the shop](#backups-and-moving-the-shop)
- [Upgrading](#upgrading)
- [Removing](#removing)
- [Troubleshooting](#troubleshooting)

## Before you start

- Check that the server clock is correct. Codes depend on the time, so a server clock that is off by more than a
  minute makes every code fail. Most hosts sync the clock automatically (NTP).
- Make sure you can reach the database (phpMyAdmin or your hosting panel). You will probably never need it, but if
  you are the only administrator it is your way back if you lose both your phone and your recovery codes
  ([RECOVERY.md](RECOVERY.md)).
- Download the right package from the releases page:

| OpenCart | Package |
|---|---|
| 4.0.2.0 – 4.1.x | `admin_2fa.ocmod.zip` |
| 3.0.0.0 – 3.0.x | `admin_2fa_oc3.ocmod.zip` |

## OpenCart 4.0.2.x and 4.1.x

1. Go to **Extensions → Installer** and click **Upload**. Choose `admin_2fa.ocmod.zip`.
   Keep the file name exactly as it is: OpenCart 4 uses it as the extension code, and the code has to be
   `admin_2fa`.
2. *Admin 2FA (TOTP)* appears in the list below the upload button. Click its green **Install** button. The files are
   copied to `extension/admin_2fa/`.
3. Go to **Extensions → Extensions** and choose **Modules** in the filter. Click the green **+** (Install) next to
   *Admin 2FA (TOTP)*.
4. Click the blue pencil (Edit), switch **Status** on and click **Save**.

OpenCart 4 only loads extensions that went through the Installer, so on OpenCart 4 the package cannot be installed
by copying files with FTP.

## OpenCart 3.0.x

1. Go to **Extensions → Installer** and click **Upload**. Choose `admin_2fa_oc3.ocmod.zip`.
   The package contains no OCMOD modification, so there is nothing to refresh under Extensions → Modifications.
2. Go to **Extensions → Extensions** and choose **Modules** in the filter. Click the green **+** (Install) next to
   *Admin 2FA (TOTP)*.
3. Click the blue pencil (Edit), set **Status** to *Enabled* and click **Save**.

<p align="center"><img src="images/settings-opencart-3.png" width="820" alt="The settings page on OpenCart 3"></p>

**Without the Installer (FTP):** unzip `admin_2fa_oc3.ocmod.zip` and upload the contents of its `upload/` folder to
the OpenCart root folder, so that `admin/` and `system/` are merged with the existing folders. If your `admin`
folder has another name, put the `admin/` files there. Then continue with step 2.

## Turning it on

Installing creates the key file, two tables (`oc_admin_2fa`, `oc_admin_2fa_log`) and two events, and leaves the
extension **switched off**, so nothing changes for anybody until you switch it on.

1. Switch **Status** on in the settings and save.
2. Open **Two-factor (2FA) → My 2FA**, scan the QR code with your authenticator app, enter the code and save the
   recovery codes.
3. Sign out and in again to see the second step.
4. When every administrator has set up 2FA, you can set **Policy** to *Required*. From then on, an administrator
   without 2FA is taken to the set-up page right after signing in.

If the settings page says *The encryption key file … is missing*, OpenCart could not write to its storage folder
during installation. Make the storage folder writable for PHP, then uninstall and install the module again
(Extensions → Extensions → Modules).

## Permissions for other user groups

OpenCart gives the user group that installs a module the permission to open and change it. Other groups need it
too if their members should see the settings page or reset the 2FA of a colleague:
**System → Users → User Groups → Edit**, then tick the module under *Access Permission* and *Modify Permission*:

| OpenCart | Permission |
|---|---|
| 4.x | `extension/admin_2fa/module/admin_2fa` |
| 3.0.x | `extension/module/admin_2fa` |

*Access* shows the settings page and the *Settings* menu item; *modify* allows saving and **Reset 2FA**. Grant
*modify* only to people you would trust with every admin account, because resetting someone's 2FA lowers that
account to password-only.

**My 2FA** (setting up, recovery codes, turning off, moving to a new phone) works for every administrator,
whatever their group.

## Backups and moving the shop

The encryption key is a file, not part of the database:

```text
<storage>/admin_2fa/secret.key.php
```

`<storage>` is OpenCart's storage folder: `system/storage/` unless you moved it (see `DIR_STORAGE` in
`config.php`). Back this file up and copy it when you move the shop to another server. Without it the stored
secrets cannot be read, and every administrator has to set up 2FA again ([RECOVERY.md](RECOVERY.md#the-key-file-is-lost-or-damaged)).
Ideally, keep the key file and the database backups in different places: one without the other reveals nothing.

## Upgrading

Settings, enrolments and the log are kept when you replace the files. Do **not** uninstall the module under
Extensions → Extensions → Modules to upgrade: that deletes every enrolment.

### OpenCart 3.0.x

Upload the new `admin_2fa_oc3.ocmod.zip` in **Extensions → Installer**. The files are replaced; nothing else is
needed. Do not remove the older entry from the *Install History* afterwards: OpenCart would delete the files of
the new version with it, because both entries list the same files.

### OpenCart 4.x

The OpenCart 4 Installer does not accept a package whose code is already installed, and removing the package first
would require uninstalling the module (which deletes every enrolment). Replace the files instead:

1. Unzip the new `admin_2fa.ocmod.zip` on your computer.
2. Upload its contents (the folders `admin/` and `system/` and the files next to them) to
   `extension/admin_2fa/` on the server, replacing the existing files.

The version number shown in Extensions → Installer stays the old one; that is only a label.

If your host runs PHP's OPcache with `opcache.validate_timestamps=0`, reset OPcache (or reload PHP) after replacing
files, so that PHP does not keep running the old code.

## Removing

**Extensions → Extensions → Modules → Uninstall** (red **−**) removes everything the extension stored: the events,
both tables (every enrolment and the log), the settings and the key file. From the next request on, administrators
sign in with their password only.

To delete the files as well:

- **OpenCart 4:** in **Extensions → Installer**, click **Uninstall** next to *Admin 2FA (TOTP)*, then **Delete**.
- **OpenCart 3:** in **Extensions → Installer → Install History**, click the red button next to the package, or
  delete the files listed in the package by FTP.

## Troubleshooting

**Every code is refused.**
Check the time on the phone (automatic date and time should be on) and on the server. In the settings, a
*Clock tolerance* of ±60 seconds helps if the phone is slightly off.

**The second step does not appear.**
Check that **Status** is on and that *you* have set up 2FA (Two-factor (2FA) → My 2FA). With the *Optional* policy,
administrators without 2FA sign in with their password only. Also check that the two `admin_2fa` events are enabled
under Extensions → Events.

**OpenCart 4: "Extension already installed!" or "File already exist!" when uploading.**
The package is already uploaded. To upgrade, follow [Upgrading](#opencart-4x). To start from scratch, uninstall the
module, then Uninstall and Delete the package in Extensions → Installer, and upload it again.

**OpenCart 4: "There are 1 extensions that need to be uninstalled before this extension can be safely removed!"**
Uninstall the module in Extensions → Extensions → Modules first.

**A page says "Two-factor authentication cannot run on this server".**
The key file or the extension's tables are missing or damaged; see
[RECOVERY.md](RECOVERY.md#the-key-file-is-lost-or-damaged).

**Locked out.**
See [RECOVERY.md](RECOVERY.md).
