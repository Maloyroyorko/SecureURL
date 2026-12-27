<p align="center">
  <img src="./logo.svg" width="760" alt="SecureURL — Maloy Roy Orko, Web Security Insights">
</p>

# 🔗 SecureURL v2.0.0

**A security-focused, self-hosted URL shortener with an advanced administration panel — built in raw PHP and MySQLi.**

[![Version](https://img.shields.io/badge/version-2.0.0-087f5b)](./CHANGELOG.md)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQLi](https://img.shields.io/badge/database-MySQLi-4479A1?logo=mysql&logoColor=white)](https://www.php.net/manual/en/book.mysqli.php)
[![License](https://img.shields.io/badge/license-MIT-blue)](./LICENSE)
[![Status](https://img.shields.io/badge/status-release%20candidate-orange)](./VERIFICATION.md)
[![Hosting](https://img.shields.io/badge/hosting-cPanel%20%7C%20Apache-FC7A1E)](./HOSTING.md)

**Developed by Maloy Roy Orko — Web Security Insights**

🌐 [Website](https://websecurityinsights.my.id/) · 💼 [LinkedIn](https://www.linkedin.com/in/maloyroyorko/) · 🐙 [GitHub](https://github.com/Maloyroyorko)

## 📖 Overview

SecureURL turns long URLs into compact, shareable links without requiring a public account. It is intended for self-hosting on PHP/MySQL-compatible shared hosting and provides moderation, configurable limits, destination previews, aggregate analytics and a separate protected administrative console.

```text
https://example.org/resources/a-long-page?category=security&topic=web
                              ↓
              https://short.example.com/i234e
```

The URL above is an illustrative custom alias. Random aliases are 10 characters by default and configurable from 8 to 24 characters.

### Why SecureURL?

- **No public registration:** create and report links without an account.
- **Simple deployment:** upload files, import one database schema and open the setup wizard.
- **Security-conscious defaults:** no server-side destination requests, previews for untrusted destinations, expiring links and explicit moderation.
- **Independent hosting:** no Composer, Node.js server, remote analytics, external CAPTCHA provider or external QR service.

> [!IMPORTANT]
> Version 2.0.0 is a release candidate. Static source checks, JavaScript checks and QR construction checks were performed; PHP runtime, MySQL concurrency, HTTP integration and independent security verification still need to pass. No vulnerability-free or production-readiness guarantee is made.

## 🧭 Documentation

| Document | Purpose |
|---|---|
| 📦 [File-based hosting manual](./HOSTING.md) | Complete cPanel setup, File Manager, phpMyAdmin, offline key generation, configuration, troubleshooting and operation. **No CLI or SSH required.** |
| 🛡️ [Security model](./SECURITY.md) | Threat model, implemented safeguards, limitations and reporting |
| 🧪 [Acceptance test plan](./TEST-PLAN.md) | Functional and security acceptance checklist |
| ✅ [Verification record](./VERIFICATION.md) | What was and was not tested |
| 📋 [Changelog](./CHANGELOG.md) | Version history |
| 📜 [License](./LICENSE) | MIT project license |
| 📚 [Third-party notices](./THIRD-PARTY-NOTICES.txt) | Bundled QR encoder attribution |

## ✨ Public features

| Feature | Behavior |
|---|---|
| 🔗 Short links | Generate a random code or choose a custom alias |
| ⏳ Expiration | 7, 30 or 90 days |
| 📋 Copy | Copy the result with one click |
| 📱 QR code | Generate and download locally in the browser |
| 🕵️ Preview | Display the original destination, hostname and a warning for HTTP |
| 🚩 Abuse report | Submit a report without a public account |
| 🗑️ Deletion request | Request removal; an administrator reviews it |
| 🌗 Theme | Light/dark mode with local browser preference |
| 📱 Responsive UI | Public and administrator views adapt to smaller screens |

An approved deletion or abuse request **disables** the link. A reauthenticated owner can permanently erase its destination; the alias remains reserved so an old shared link cannot later point to a different destination. Anonymous users never receive permission to remove another user's link directly.

## 🖥️ Admin dashboard

| Module | Controls |
|---|---|
| 📊 Overview | Total, active and expired links; recorded opens; pending requests; blocked addresses and daily denials |
| 🔗 Links | Paginated search, filter, edit, enable, disable, bulk actions and owner-only erasure |
| 🚩 Requests | Review deletion and abuse reports and approve/reject |
| 📈 Analytics | Daily aggregate opens, popular links and per-link counts |
| 🛡️ Security | Domain policies, IP blocking, CAPTCHA on public mutations and login, configurable rate limits |
| 👥 Accounts | First owner, moderator creation, access revocation, password changes and optional authenticator |
| ⚙️ Settings | Site name, public creation toggle, code length and default expiration |
| 📥 Export | Reauthenticated owner CSV export of up to 10,000 non-deleted records |
| 🧹 Maintenance | Erase expired destinations, remove old counters and logs, preserve reserved aliases |
| 📜 Audit | Administrative actions and login events |

### 👤 Roles

| Permission | Anonymous visitor | Moderator | Owner |
|---|:---:|:---:|:---:|
| Shorten URLs and submit reports | ✅ | ✅ | ✅ |
| Resolve eligible short links | ✅ | ✅ | ✅ |
| Review reports, enable/disable links | ❌ | ✅ | ✅ |
| Edit destinations or permanently erase links | ❌ | ❌ | ✅ |
| Change security settings and domain policies | ❌ | ❌ | ✅ |
| Manage moderators and export records | ❌ | ❌ | ✅ |

Sensitive owner operations require password reauthentication and a fresh TOTP code if configured.

## 🏗️ Architecture

```mermaid
flowchart TD
    A[Anonymous visitor] --> B[CAPTCHA + CSRF + rate limit]
    B --> C[PHP URL and alias validation]
    C --> D[(MySQL / MariaDB)]
    E[Short link visitor] --> F[Clean URL resolver]
    F --> D
    F --> G{Trusted HTTPS host and direct mode?}
    G -->|No| H[Show destination preview]
    G -->|Yes| I[302 redirect]
    J[Authenticated administrator] --> K[Admin panel]
    K --> D
    L[Deletion or abuse request] --> B
    K --> M[Approve: disable link]
    K --> N[Owner reauth: erase destination]
```

All database operations use MySQLi. The server does not fetch, resolve, download or probe destinations. Analytics count recorded opens, not verified individual people or destination clicks.

## 🔐 Security architecture

| Threat / concern | Implemented control |
|---|---|
| SQL injection | MySQLi parameterized statements and scoped DB account |
| Cross-site scripting | HTML encoding and restrictive Content Security Policy |
| Cross-site request forgery | Session-bound CSRF token and POST-only mutations |
| Server-side request forgery | No server-side network access to destination URLs |
| Brute force and spam | Local CAPTCHA and atomic fixed-window database counters |
| Unauthorized administrative access | Owner/moderator authorization and reauthentication |
| Password compromise | Argon2id where available; bcrypt fallback; optional TOTP |
| Session fixation / stale access | Strict cookie-only sessions, ID renewal, timeouts and revocation/version checks |
| OTP replay | Monotonic database-backed verification counter |
| Host / header manipulation | Fixed configured base URL; strict scheme and authority validation |
| Phishing and abuse | Destination preview, exact host policies, report review and revocation |
| Sensitive file exposure | Apache restrictions; deploy only required runtime files |
| Privacy | Aggregate analytics, keyed IP digests and private audit retention |

### Safe forwarding behavior

- Untrusted destinations always show a preview.
- Direct 302 redirects require both direct mode and an explicit allow decision for the exact HTTPS hostname.
- Blocking a domain affects existing links as well.
- A trusted hostname is not a guarantee of safe content. No reputation scanning is performed.
- Local image CAPTCHA is defense in depth, not proof against OCR, automation or CAPTCHA-solving services.
- Infrastructure request limits, HTTPS, a dedicated origin, monitoring and periodic cleanup are essential before public launch.

## 🧰 Technology and requirements

| Component | Requirement |
|---|---|
| Backend | Patched, supported 64-bit PHP 8.2+ |
| Database | MySQL 8 or maintained MariaDB with InnoDB |
| Extensions | MySQLi/mysqlnd, GD, sessions, Sodium for optional TOTP |
| Frontend | HTML5, CSS3, JavaScript and bundled licensed QR encoder |
| Hosting | Apache 2.4 with mod_rewrite; cPanel/LiteSpeed equivalent configuration |
| Transport | HTTPS and secure session configuration |
| Dependencies | No Composer or external JS CDN |

## 🚀 Install through File Manager — no terminal

1. Download the repository as ZIP: **Code → Download ZIP**.
2. Create a dedicated subdomain and database in cPanel.
3. Use phpMyAdmin to import `database.sql`.
4. Open the downloaded `setup-keys.html` locally in a trusted browser to generate the APP_KEY, SETUP_TOKEN and SETUP_HASH. Do not upload that tool.
5. Edit the empty fallback values in `config.php` privately.
6. Upload **only** the runtime files listed in [HOSTING.md](./HOSTING.md).
7. Open the HTTPS `/install.php` page and create the owner account.
8. Clear the setup hash and delete the installer after successful setup.
9. Sign in at `/login.php`, enable TOTP, verify the security settings and complete the acceptance checklist.

**Follow the full [step-by-step hosting manual](./HOSTING.md)** for exact fields, screenshots-independent instructions, file permissions, DNS/HTTPS checks, and troubleshooting. This is a new v2 database schema; do not import it over a v1 database.

## 📂 Flat project structure

```text
SecureURL/
├── index.php              # Anonymous shortening form
├── redirect.php           # Short-link resolution and preview
├── report.php             # Abuse and deletion requests
├── admin.php              # Administration and analytics
├── login.php              # Protected login
├── logout.php             # POST-only logout
├── install.php            # One-time setup
├── captcha.php            # Local image CAPTCHA
├── functions.php          # Validation, DB, auth and shared helpers
├── config.php             # Empty configuration template
├── database.sql           # Fresh installation schema
├── style.css              # Interface theme and responsive layout
├── script.js              # Theme, clipboard and QR UI
├── qrcode.js              # Local licensed QR encoder
├── .htaccess              # Apache routing and access restrictions
├── setup-keys.html        # OFFLINE ONLY — do not deploy
├── router.php             # LOCAL DEVELOPMENT ONLY — do not deploy
├── tests.php              # CLI tests — do not deploy
├── logo.svg               # Repository branding
├── HOSTING.md
├── SECURITY.md
├── TEST-PLAN.md
├── VERIFICATION.md
├── CHANGELOG.md
├── THIRD-PARTY-NOTICES.txt
└── LICENSE
```

## 🧪 Verification and release readiness

| Check | Status |
|---|---|
| Static source and structural checks | ✅ Performed |
| JavaScript syntax and QR construction | ✅ Performed |
| PHP syntax and unit tests | ⏳ Pending runtime |
| Database CRUD and concurrent limits | ⏳ Pending runtime |
| Browser HTTP acceptance and accessibility | ⏳ Pending deployment test |
| Independent security assessment | ⏳ Pending |

See [VERIFICATION.md](./VERIFICATION.md) and [TEST-PLAN.md](./TEST-PLAN.md). Test on a dedicated staging installation with synthetic destinations and credentials before enabling anonymous access. Do not mistake a structural check for an exploit-resistance proof.

## 📜 License and credit

MIT — see [LICENSE](./LICENSE). The bundled QRCode module retains its upstream MIT attribution in [THIRD-PARTY-NOTICES.txt](./THIRD-PARTY-NOTICES.txt).

**Credit to: Maloy Roy Orko — Web Security Insights**

- 🌐 [websecurityinsights.my.id](https://websecurityinsights.my.id/)
- 💼 [LinkedIn: Maloy Roy Orko](https://www.linkedin.com/in/maloyroyorko/)
- 🐙 [GitHub: Maloyroyorko](https://github.com/Maloyroyorko)

For security concerns, contact the author privately and coordinate disclosure. Do not publish credentials, sensitive URLs or real visitor data.
