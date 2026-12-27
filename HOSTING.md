# 📦 SecureURL v2.0.0 — Complete File-Based Hosting Manual

**Credit to: Maloy Roy Orko — Web Security Insights**

[Website](https://websecurityinsights.my.id/) · [LinkedIn](https://www.linkedin.com/in/maloyroyorko/) · [GitHub](https://github.com/Maloyroyorko)

This manual uses only your hosting control panel, browser, local file editor and archive extractor. No SSH, Terminal, shell commands, Composer, npm, or remote key generator are required. The menu names may vary with your cPanel/LiteSpeed provider; ask hosting support when your account does not expose a required feature.

> Version 2.0.0 is a release candidate. Configure it on a dedicated staging subdomain first. The code has not yet passed live PHP/MySQL and end-to-end acceptance tests. Do not expose a public instance until the checks in this manual and TEST-PLAN.md pass.

## 1. 📋 Prerequisites

| Requirement | Detail |
|---|---|
| Hosting | Apache 2.4 or compatible LiteSpeed configuration, with .htaccess and rewrite support |
| PHP | Supported patched 64-bit PHP 8.2 or newer |
| Extensions | mysqli/mysqlnd, GD, sessions, Sodium for optional authenticator |
| Database | MySQL 8 or maintained MariaDB, InnoDB |
| HTTPS | Valid certificate for your actual hostname |
| Access | cPanel File Manager, database manager/wizard, phpMyAdmin, PHP settings and SSL |
| Browser | Current Chromium, Firefox or other browser supporting Web Crypto and clipboard/Canvas APIs |

Use a dedicated domain or subdomain, for example `short.example.com`. This separates administrative cookies and application origin from other web apps. The example address is a placeholder, not your actual domain.

## 2. 📥 Download and extract

1. Open the [SecureURL GitHub repository](https://github.com/Maloyroyorko/SecureURL).
2. Choose **Code → Download ZIP**.
3. In Windows File Explorer, right-click the ZIP and choose **Extract All**. On macOS, open the ZIP with Archive Utility.
4. Open the extracted folder and confirm it contains index.php, admin.php, config.php, database.sql, install.php, setup-keys.html and the other files listed in the deployment table below.
5. Keep this original ZIP and folder privately as your baseline. Make a working copy for configuration. Never upload a copy containing secrets back to GitHub.

## 3. 🌐 Create the subdomain and enable SSL

1. Sign in to cPanel using your hosting provider's official control panel link.
2. Open **Domains → Create a New Domain** (older panels may have **Subdomains**).
3. Enter your desired hostname, such as `short.example.com`. Do not select "Share document root" with another application.
4. Note the actual **Document Root** shown by cPanel. It may be `/home/ACCOUNT/short.example.com` or `/home/ACCOUNT/public_html/short`. Do not guess this path.
5. If DNS is managed by your host, confirm the new record in **Zone Editor**. If DNS uses a third-party provider, create the record it requires: typically an A record for the subdomain pointing to the verified hosting IP (or a CNAME if your provider specifies one). Do not copy a random IP from a tutorial.
6. Wait until the hostname resolves to the intended host. Use cPanel's SSL panel or **SSL/TLS Status → Run AutoSSL**, if offered. Confirm the browser shows a valid certificate on the actual hostname.
7. Enable **Force HTTPS Redirect** in the Domains panel or ask your hosting provider to set the redirect at the virtual host. Never enter credentials over HTTP.

If a proxy/CDN is in use, configure Full (strict) or its equivalent with a valid origin certificate. Have the provider configure trusted proxy handling so PHP sees the actual client address and verified HTTPS. SecureURL intentionally does not accept arbitrary Forwarded or X-Forwarded-For headers.

## 4. 🐘 Configure PHP

1. Open **MultiPHP Manager** or **Select PHP Version**.
2. Select the new domain and choose a maintained, patched PHP release (8.2 minimum; use a supported release offered by your provider).
3. Under **Extensions**, ensure mysqli, mysqlnd, GD, sessions and Sodium are available. Sodium is required to enable the optional authenticator factor.
4. Open **MultiPHP INI Editor** or the provider's PHP configuration UI.
5. Set display_errors to Off and log_errors to On. Keep logs outside the public document root.
6. Ask the provider to ensure a private session storage path, appropriate PHP memory/time limits, and a request-body limit around 16–32 KB for the app. Do not use a writable shared session path accessible to other customers.
7. Save and confirm settings apply to the new domain.

## 5. 🗄️ Create database and user

1. Open **Database Wizard** (sometimes labeled **MySQL Database Wizard**).
2. Create a dedicated database, for example `secureurl`. cPanel may prepend your account name, such as `ACCOUNT_secureurl`. Copy the exact resulting name.
3. Create a dedicated database user, for example `secureurl_app`, again retaining the actual prefix.
4. Use the cPanel password generator for a strong, unique random database password; store it in your password manager. For GUI configuration simplicity, a long alphanumeric random password is acceptable and avoids escaping complications.
5. Associate the user with the new database. Grant only **SELECT, INSERT, UPDATE, DELETE** for the application. No global grants, DROP, ALTER, or administrator/root access.
6. Save the exact hostname, database name, username and password. The database host is usually localhost, but use the value from your hosting provider.
7. Your phpMyAdmin administrator must have schema creation permissions. If cPanel provides only the application user, have hosting support import the schema or temporarily use a separate schema-import user and remove its creation privileges afterward. Do not grant the production application CREATE/DROP privileges.

### Example database details (placeholders only)

| Field | Example |
|---|---|
| Database hostname | localhost |
| Database name | ACCOUNT_secureurl |
| Database user | ACCOUNT_secureurl_app |
| DB password | your unique random password |

## 6. 📤 Import the schema in phpMyAdmin

1. Open **phpMyAdmin** in cPanel.
2. Select the newly created EMPTY database in the left sidebar. Double-check the exact database name before making changes.
3. Click **Import → Choose File**.
4. Select the original downloaded database.sql from your local extracted folder.
5. Leave format as SQL. Click **Import** (or **Go**) once and wait for the success result.
6. Refresh the database sidebar. Confirm the tables: settings, admins, links, daily_opens, security_daily, reports, limits, blocked_ips, domains, audit.
7. Click the settings table and choose Browse. There should be one row with id 1 and installed 0. No administrator is created by the schema.
8. If the import fails, inspect the phpMyAdmin error and correct the privileges/configuration. Do not repeatedly import into a partially populated or existing production database. Start with a dedicated empty database after backup, if appropriate.

Do not reuse a SecureURL v1 database. Migration is not included. Existing sites must be backed up and kept separate.

## 7. 🔑 Generate installation secrets locally — no CLI

The provided setup-keys.html is a self-contained offline utility. It uses the browser's cryptographic random generator and SHA-256 implementation. It is not a site page.

1. Disconnect from the internet if desired. Double-click the downloaded **setup-keys.html** and open it in a current trusted browser.
2. Confirm the address bar begins with a local file URL. Do not visit someone else's copy online.
3. Press **Generate keys**.
4. Three labeled values appear:
   - APP_KEY — a random 64-character hexadecimal encryption/HMAC key.
   - SETUP_TOKEN — a separate random 64-character hexadecimal one-time token.
   - SETUP_HASH — the SHA-256 digest of the setup token.
5. Copy them to a private password manager or other secure local storage. Do not paste them into public chat, an online generator, email, a screenshot, or the GitHub repository.
6. Keep the raw setup token for the browser installer. Only APP_KEY and SETUP_HASH belong in config.php.
7. Press Clear and close the utility when finished. Never upload setup-keys.html to the web root.

If Web Crypto is unavailable, update your browser or use another trusted browser that supports it for local files. Do not replace the key with a memorable phrase or an online-generated value.

## 8. 📝 Configure config.php (locally or securely in File Manager)

Open the working copy of config.php in Notepad, Notepad++, VS Code or cPanel's text editor. Leave the PHP syntax and environment lookup intact; replace only the fallback strings with the correct private values. The format below contains placeholders, not real secrets:

```php
return [
    'base_url' => getenv('SHORT_BASE_URL') ?: 'https://short.example.com',
    'db_host' => getenv('SHORT_DB_HOST') ?: 'localhost',
    'db_name' => getenv('SHORT_DB_NAME') ?: 'ACCOUNT_secureurl',
    'db_user' => getenv('SHORT_DB_USER') ?: 'ACCOUNT_secureurl_app',
    'db_password' => getenv('SHORT_DB_PASSWORD') ?: 'YOUR_PRIVATE_DB_PASSWORD',
    'app_key' => getenv('SHORT_APP_KEY') ?: 'YOUR_64_HEX_APP_KEY',
    'setup_hash' => getenv('SHORT_SETUP_HASH') ?: 'YOUR_64_HEX_SETUP_HASH',
    'local_development' => false,
];
```

- Base URL must exactly match the real HTTPS site and optional directory prefix, without a trailing slash. The app generates links from this value, not the request Host header.
- APP_KEY/SETUP_HASH must contain exactly 64 lowercase hexadecimal characters, with no spaces.
- Never enter the raw SETUP_TOKEN into config.php.
- Keep local_development false.
- If a database password includes an apostrophe or backslash, it must be correctly escaped inside the PHP single-quoted string; using a long random alphanumeric password avoids this complexity.
- If your hosting provider supplies private environment variables, they take precedence; keep the fallback fields empty and use the provider's secure configuration panel instead.
- Never upload your populated configuration to GitHub or store a .bak/.txt/public archive containing it.
- Save as config.php, not config.php.txt. In File Explorer enable file name extensions if needed.

## 9. 📁 Upload only runtime files via File Manager

Open cPanel **File Manager**, select **Settings → Show Hidden Files (dotfiles)**, then navigate to the specific document root recorded in Step 3.

Upload the following files directly into that directory (not inside an extra SecureURL-main folder):

| Upload? | Filename | Function |
|---|---|---|
| ✅ | index.php | Public shortening |
| ✅ | redirect.php | Clean link resolution |
| ✅ | report.php | Requests and reports |
| ✅ | admin.php | Admin dashboard |
| ✅ | login.php | Authentication |
| ✅ | logout.php | Logout |
| ✅ | install.php | Initial setup only; delete after successful installation |
| ✅ | captcha.php | Image verification |
| ✅ | config.php | Private hosting configuration |
| ✅ | functions.php | Internal helpers |
| ✅ | style.css | UI styles |
| ✅ | script.js | Local UI interaction |
| ✅ | qrcode.js | Local QR code engine |
| ✅ | .htaccess | Routing and private-file restrictions |

**Do not deploy:** database.sql, setup-keys.html, router.php, tests.php, logo.svg, README.md, HOSTING.md, SECURITY.md, VERIFICATION.md, TEST-PLAN.md, CHANGELOG.md, LICENSE, THIRD-PARTY-NOTICES.txt, .git, .github, .gitignore, the ZIP archive, configuration backups or private exports. Retain license and third-party notices privately with the complete distribution.

You can make a ZIP of only the runtime files using Windows File Explorer or your local archive utility, upload it, extract it in File Manager, and then **delete the uploaded ZIP**. Never leave an archive containing populated config.php in the document root. Alternatively, use multi-select upload to avoid any temporary public archive.

Check that the root contains index.php immediately, and the hidden .htaccess file is present. Use File Manager's **Permissions** action if needed: typical permissions are 755 for directories and 644 for ordinary files, but set config.php to the most restrictive readable permissions supported by your PHP runtime and account (often 600 or 640). Ask hosting support if PHP cannot read it; never use 777. Keep code non-writable by unrelated users.

## 10. 🔒 Pre-install checks

- Confirm SSL works on the actual domain.
- Confirm PHP executes rather than serving source.
- Open the hostname followed by /config.php and /functions.php in your own browser: the expected server response is 403 (not any file content; do not proceed if either file is accessible).
- Check that .htaccess is active and your host supports Options, FilesMatch and rewrite rules. If unsupported, request equivalent virtual-host restrictions from your provider.
- Confirm database credentials are correct and setup hash is configured.
- Ensure request limits at the web server/CDN are applied; SecureURL's application counters cannot protect resources before PHP runs.

## 11. ✅ Install through the browser

1. Visit `https://YOUR_SHORT_DOMAIN/install.php`. The address must use HTTPS.
2. Enter the raw SETUP_TOKEN from Step 7.
3. Choose a unique owner username (3–32 allowed lowercase letters/digits and selected punctuation).
4. Enter and confirm a strong, unique 14–72-byte password. Store it in your password manager.
5. Solve the displayed CAPTCHA.
6. Submit **Install securely**. The application verifies the token, locks the installation record, creates the owner, and marks the installation complete. It redirects to the login screen.
7. After installation succeeds, open config.php privately and remove the setup_hash fallback value (or clear the environment variable); retain the APP_KEY unchanged.
8. Delete install.php from the document root via File Manager. If you see a backup copy created by your editor, remove it from the web root too.
9. Verify /install.php is no longer accessible. Do not reset the database's installed flag to circumvent the setup lock.

## 12. 👤 First admin login and settings

1. Visit /login.php on your domain.
2. Enter your owner username and password; leave authenticator code blank until enabled. Solve CAPTCHA.
3. Go to **Accounts → Authenticator verification → Start enrollment**.
4. Reenter the current password. Copy the manual secret into a trusted authenticator app as time-based SHA-1, six-digit, 30 seconds.
5. Enter a fresh authenticator code to confirm enrollment. You are signed out; sign in again with password, CAPTCHA and a new time code. Codes cannot be reused.
6. In **Security & settings**, configure the name, public creation, code length, expiry, and limits. Leave direct redirect off initially. A conservative policy may require allowlisted destinations only.
7. Reauthenticate for sensitive actions. If a time code was already consumed, wait for the next one.
8. Add a moderator from Accounts only if needed. Give them a unique initial password securely; have them change it. Moderators cannot change owner/security settings or permanently erase destinations.

### Recommended initial settings

| Setting | Recommendation |
|---|---|
| Public shortening | Disabled until acceptance tests are complete; test on staging first |
| Create quota | 5 per IP per hour to start |
| Report quota | 5 per IP per hour to start |
| Login quota | 5 per IP per 15 minutes |
| Default expiry | 30 days |
| Random code length | 10 or more |
| Require trusted domains | On for a restricted service; off only with effective moderation |
| Direct redirects | Off unless an exact HTTPS domain has been reviewed |
| Owner MFA | Enabled |

The database-backed counters use fixed windows and also enforce global ceilings. At a window boundary, requests may burst; edge controls and monitoring remain necessary.

## 13. 🔗 Public use

1. Open the site homepage.
2. Enter an ordinary HTTP(S) URL belonging to an authorized, benign test site.
3. Optionally enter a lowercase custom alias 5–32 characters, such as `i234e`. Reserved names and invalid characters are refused.
4. Choose 7, 30 or 90 days, complete CAPTCHA and click Shorten URL.
5. Copy the short URL or download its QR image. No public registration is required.
6. Open the resulting address from a separate browser window. Review the destination. The visitor sees a preview for untrusted hosts, then clicks Continue.
7. To request deletion or report abuse, open Report a link and submit the code or full local short URL with a brief reason and CAPTCHA.

Do not shorten sensitive access URLs, passwords, reset codes or private tokens. A short link is public and does not convey access control. Analytics count successful resolver opens, not unique visitors or confirmed destination clicks.

## 14. 🧑‍💻 Admin operations

| Task | Where / how |
|---|---|
| Find a link | Links → search by code or host, filter status |
| Disable a link | Select the row(s), choose Disable, apply |
| Enable a link | Select a disabled, unexpired link, choose Enable |
| Edit destination | Owner chooses the link, enters the permitted new URL and reauthenticates; link becomes disabled until reviewed |
| Permanently erase destination | Owner selects links, chooses permanent erase, supplies current password and TOTP if enabled; old alias stays reserved |
| Process deletion or abuse request | Requests → review reason → Approve (disables link) or Reject |
| Control domain policy | Security & settings → exact hostname → Allow, Block, or Remove; reauthenticate |
| Restrict links to permitted hosts | Enable Require trusted domains; explicitly allow reviewed hostnames |
| IP block | Security & settings → enter IP/duration; reauthenticate; app retains a keyed fingerprint rather than raw address |
| Remove IP block | Select the stored fingerprint and reauthenticate |
| View analytics | Analytics → last 30 days and most-opened links |
| Export | Links → Export links; owner reauthentication required; latest 10,000 non-deleted links |
| Audit | Audit log → review admin activity and authentication events |
| Maintain | Security & settings → Run cleanup; owner reauthentication required |
| Sign out | Use the Sign out button rather than merely closing the tab |

## 15. 🧪 Browser-only acceptance checklist

Test against your own staging installation using synthetic destinations and users. Check the accompanying TEST-PLAN.md for broader engineering tests.

- [ ] The homepage loads over HTTPS, and public visitors can shorten a link without logging in.
- [ ] Invalid destinations and duplicate/custom invalid aliases are rejected.
- [ ] A wrong or expired CAPTCHA is rejected. Reloading and solving the new image works.
- [ ] The generated clean path (without .php/?c=) resolves correctly.
- [ ] Destination preview, copy and QR download work; scan the QR with a device you control to confirm its actual destination.
- [ ] A valid deletion request appears under Requests and does not alter links before review.
- [ ] Approving a report disables the link; rejecting a report leaves it unchanged.
- [ ] Owner-only permanent erase keeps the alias reserved.
- [ ] Login rejects incorrect credentials and CAPTCHA. A valid moderator account cannot change security settings or erase links.
- [ ] Open a second browser, log in as a test moderator, then revoke that moderator; verify its next administrative request is denied.
- [ ] TOTP works with fresh codes; password changes and logout revoke existing sessions as documented.
- [ ] Set a low creation/report limit on staging, submit benign test forms until the quota is reached and verify the next request is refused.
- [ ] Block a synthetic test hostname and verify an existing link to it stops resolving. Test direct redirect only with a trusted HTTPS destination you own.
- [ ] Test your own spare authorized client IP (not the current admin address) and confirm unblock restores access.
- [ ] Private includes/configuration are denied, installer removed, and no backup/test/setup file is deployed.
- [ ] Mobile navigation, dark/light theme, keyboard access, admin tables and moderation forms work.
- [ ] Complete PHP lint, database integration, concurrency and independent security review before a public production launch; these are separate engineering gates.

## 16. 💾 Backups and upgrades

In cPanel use **Backup Wizard → Back Up** or your provider's supported backup interface. Download the database export and configuration privately; do not export credentials to a public folder. Save the APP_KEY securely along with the database because it protects TOTP secrets and IP fingerprints. CSV export is only a list of links, not a full backup. Restore into a dedicated private staging database to test recovery.

For upgrades, preserve the current database/configuration, read changelog and migration instructions, and deploy first to staging. Do not overwrite the populated config.php with the public template. Do not re-import database.sql into an existing database unless the release explicitly instructs it. Version 2 has no v1 migration. Run maintenance regularly for expired destinations, reviewed reports, audit logs, old rate buckets and traffic aggregates. Review pending reports promptly.

## 17. 🛠️ Troubleshooting

| Symptom | What to check through the control panel |
|---|---|
| 403 before opening the homepage | HTTPS enabled, trusted proxy handling, configured domain and no IP block |
| 503 / configuration unavailable | Empty placeholder, incorrect APP_KEY, database hostname/name/user/password, supported PHP version, required extensions and permissions |
| Installation disabled | Database already marked installed, setup hash missing/incorrect, installer removed; do not force-reset an existing installation |
| Database import error | Empty selected database, schema-import privileges, database version, SQL format |
| Database errors after installation | Database user assigned to correct database, scoped SELECT/INSERT/UPDATE/DELETE access, correct prefix |
| CAPTCHA image missing | GD extension and HTTPS/session settings; reload; review private error log with host support |
| Login loops or session fails | PHP session save path, cookie settings, valid SSL and proxy handling; use the exact configured domain |
| Clean link 404 | .htaccess visible in File Manager, uploaded to the correct directory, mod_rewrite enabled and alias valid |
| HTTP 500 after .htaccess | Ask host to support required Options, FilesMatch, Require and mod_rewrite/AllowOverride or equivalent configuration; do not remove protections blindly |
| Links point to the wrong host | Update the configured base URL to the exact public HTTPS URL and path |
| QR not visible | Verify script.js and qrcode.js uploaded, browser JavaScript enabled, CSP and browser console; copy the URL manually if needed |
| Unexpected IP blocks | Behind proxy: verify trusted real-IP handling with host; never trust arbitrary request forwarding headers |
| HTTP 429 | A fixed-window quota has been reached; wait for its reset, check admin metrics, and adjust limits responsibly on your own service |
| Lost password / MFA | Use the authorized hosting/database administrator and offline recovery process; no public reset or backdoor |
| Error details visible | Set display_errors Off and keep logs private; take the application offline until resolved |

## 18. 🛡️ Production checklist

Use valid HTTPS, private configuration and backups, dedicated domain/origin, trusted proxy configuration, an account with scoped database privileges, current PHP/database patches, secure session storage, owner TOTP, edge request/body/time limits, monitoring, moderation and retention. Do not enable unrestricted public service without validating those controls. The local CAPTCHA can be automated; consider a stronger accessible edge challenge if necessary. Never claim that any URL shortener is inherently safe or vulnerability-free.

**Credit to: Maloy Roy Orko — Web Security Insights**
