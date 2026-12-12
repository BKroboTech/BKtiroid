# BKtiroid · Installation guide

[Türkçe](INSTALL.md) · **English** · [Deutsch](INSTALL.de.md)

This guide installs BKtiroid on your own shared hosting (DirectAdmin, cPanel, Plesk).
No SSH, Composer or Node.js is **needed**: the release package contains everything, `vendor/` included.

---

## 1. Requirements

| | Minimum |
|---|---|
| PHP | **8.2** or newer |
| PHP extensions | `pdo_mysql`, `openssl`, `mbstring`, `json`, `session` (required) · `curl`, `gmp`, `zip`, `gd` or `imagick` (recommended) |
| Database | MySQL 5.7+ or MariaDB 10.4+ (`utf8mb4`) |
| HTTPS | Required: notifications and "add to home screen" only work over HTTPS |
| Cron | A scheduled task that can run every 15 minutes |
| Disk | ~60 MB plus your uploaded lab documents |

If a recommended extension is missing the installation still completes, but that feature will not work:
`curl`/`gmp` → notifications, `zip` → backups, `gd`/`imagick` → photo documents and PDF charts.
The first wizard step shows each of them in green, orange or red.

> **On hosts with CloudLinux "PHP Selector"** (the "Select PHP version" page in DirectAdmin/cPanel) tick **`nd_pdo_mysql`**
> instead of `pdo_mysql`; the two cannot be selected together ("conflicting"). The same applies to `mysqli` → `nd_mysqli`.

## 2. Download the package

Download `bktiroid-vX.Y.Z.zip` of the latest version from the **Releases** page on GitHub.
Optionally verify it with the `.sha256` file next to it.

> Do **not** use "Code › Download ZIP" of the repository: it has no `vendor/` folder.

## 3. Subdomain and folder

1. Create a domain or subdomain in your hosting panel (e.g. `tiroid.example.com`).
2. If possible, point its **document root** to the package's `public/` folder.
   - **DirectAdmin:** Subdomain settings › custom document root (or *Domain Setup › Document root*).
   - **cPanel:** Domains › subdomain › *Document Root*, e.g. `tiroid/public`.
   - **Plesk:** Websites & Domains › *Hosting Settings* › *Document root*, e.g. `httpdocs/public`.
3. If you cannot change the document root, that is fine: the `.htaccess` file in the package root forwards every
   request into `public/` and blocks direct access to folders such as `app/`, `config/` and `storage/`.

## 4. Upload the files

1. Unzip the package on your computer; it contains a `bktiroid-vX.Y.Z/` folder.
2. Upload the **contents** of that folder (`app/`, `public/`, `config/`, `storage/` …) to the domain's folder
   with FTP or the panel's file manager. If the file manager can extract archives, uploading the zip and
   extracting it on the server is much faster.
3. Make sure `storage/` and `config/` are **writable** by PHP (default permissions usually work; 755 for folders if needed).

## 5. Database

Create an empty MySQL/MariaDB database and a user with full rights on it in the panel.
Note the database name, user name and password. The wizard creates the tables.

## 6. SSL (HTTPS)

Enable a free Let's Encrypt certificate for the domain in the panel
(DirectAdmin: *SSL Certificates*, cPanel: *SSL/TLS Status* or *AutoSSL*, Plesk: *SSL/TLS Certificates*).
BKtiroid redirects HTTP requests to HTTPS by itself.

## 7. Setup wizard

Open your domain in a browser; on the first visit the `/install` wizard appears. The language can be picked at the top.

1. **Environment check** — fix any red line first (usually the PHP version or an extension in the panel).
2. **Database** — the details from step 5. The connection is tested and the tables are created.
3. **Application** — site address (e.g. `https://tiroid.example.com`, no trailing `/`), language, time zone.
4. **User** — name (optional), e-mail, password (at least 10 characters) and a 4-digit PIN.
   New devices ask for the password, later visits for the PIN.
5. **E-mail** — PHP `mail()` or SMTP, with a test e-mail. Can be skipped; needed for the monthly backup.
6. **Notification keys** — VAPID keys are generated automatically.
7. **Cron** — shows your cron line and web-cron address; see the next section.
8. **Finish** — the settings are written to `config/config.php` and the wizard locks itself (`config/install.lock`).

> `config/config.php` holds the application key, the database password and the notification keys.
> Never share it and **never delete it**: without the key the stored backup password and remembered devices stop working.

## 8. Cron (scheduled task)

Reminders, the breakfast timer notification, lab/appointment reminders and the monthly backup run through cron.
Add the line from wizard step 7 so that it runs **every 15 minutes**:

```
*/15 * * * * php /home/USER/domains/tiroid.example.com/cron/run.php >/dev/null 2>&1
```

The folder path differs per host; use the line the wizard shows. Some hosts need the full path instead of `php`
(e.g. `/usr/local/bin/php`); the panel's cron page usually tells you.

- **DirectAdmin:** *Advanced Features › Cron Jobs* › minute `*/15`, others `*`, and the command part of the line.
- **cPanel:** *Advanced › Cron Jobs* › "Common Settings: Once Per Fifteen Minutes" › command.
- **Plesk:** *Websites & Domains › Scheduled Tasks* › *Run a PHP script* › script `cron/run.php`, "Cron style" `*/15 * * * *`.

If your host can only call a URL (or you use an external cron service), call the wizard's
**web-cron address** (`https://…/cron/run?token=…`) every 15 minutes. Keep this address secret.

To check that it works, see whether the reminder arrives after the reminder time. If you run the cron command by hand
(e.g. a "Run now" button in the panel), its output starts with `ok sent=…`.
The "Send a test notification" button (Settings › Reminders and notifications) shows whether the device receives notifications, independent of cron.

**Tip — verify cron during the first days.** Write the output to a file instead of `/dev/null`:

```
*/15 * * * * /usr/local/bin/php /home/USER/domains/tiroid.example.com/cron/run.php >> /home/USER/domains/tiroid.example.com/storage/logs/cron.log 2>&1
```

After 15–20 minutes `storage/logs/cron.log` should contain lines like `ok sent=0 delivered=0 links_purged=0 backups=0`.
Once it has run fine for a few days, change the end back to `>/dev/null 2>&1` and delete `cron.log`.

## 9. First use

After the installation, open the address on your phone, sign in and follow "Getting started" on the Today screen:
choose the medication, tick the tablets you have, enter the daily dose. For adding to the home screen and
notifications see the [User guide](USER_GUIDE.en.md).

## 10. Updating

1. Download a backup: Settings › Backup › **Download full backup**.
2. Download and unzip the new release.
3. Upload the files over the existing ones. **Do not touch:**
   `config/config.php`, `config/install.lock` and the contents of `storage/`.
4. Open the site. Database changes are applied automatically on the first request; before that, a safety backup
   is written to `storage/backups/`.

If you deploy from your own GitHub copy, `.github/workflows/deploy.yml` uploads over FTP with the same rules
(repository secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`).

## 11. Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| Blank page / error 500 | PHP is older than 8.2. Upgrade PHP in the panel. Details: `storage/logs/` |
| "404" or no CSS | `mod_rewrite` is off, or `.htaccess` was not uploaded (hidden file). Show hidden files in your FTP program. |
| `/install` or a page shows "403 Forbidden" | The host's firewall (ModSecurity/Imunify) may block some URLs. This is why the wizard uses `/setup/1` … for its steps. If another page shows 403, ask your host which rule blocks it for this domain. |
| `pdo_mysql` is red in the environment check | In CloudLinux PHP Selector tick `nd_pdo_mysql` instead of `pdo_mysql` (see section 1). |
| No `cron.log` / cron does not run | Use the full PHP path in the cron command (e.g. `/usr/local/bin/php`) and copy the folder path from wizard step 7. |
| The wizard keeps coming back | `config/` is not writable; `config.php` and `install.lock` could not be written. |
| No notifications | Cron is not running, `curl`/`gmp` is missing, or on iPhone the app was not added to the home screen (iOS 16.4+ needed). |
| Notifications are late | Cron runs every 15 minutes; a few minutes of delay is normal. |
| No monthly backup | No e-mail settings, no backup password, or the server cannot create encrypted (AES) zips. See the notice in Settings › Backup. |
| Forgot the PIN | Use "Forgot PIN · sign in with password" on the PIN screen, then set a new PIN in Settings › Security. |
| Forgot the password | v1.0 has no password reset. Keep the password in a password manager. Changing it also needs the current password; open an issue in the repository for help. |

Error logs are in `storage/logs/app-YYYY-MM-DD.log`; e-mail addresses and database values are masked before they are written.
Still make sure you share no personal data when reporting a problem.

## 12. Support and contact

- **Bug reports and ideas:** the [Issues](https://github.com/BKroboTech/BKtiroid/issues) page on GitHub.
- **Security vulnerabilities:** do not open a public issue; write to the address in [SECURITY.md](../SECURITY.md).
- **Other questions:** [info@bahadirkondur.com](mailto:info@bahadirkondur.com)

Never include health data, passwords, the contents of `config/config.php` or your cron/status URLs in any message.
