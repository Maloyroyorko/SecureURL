# Security design

Credit to: Maloy Roy Orko - Web Security Insights

## Threat model and controls

- Public visitors may submit hostile input and repeatedly attempt creation or moderation requests. The server validates URL authority and code, performs no DNS resolution, remote requests, previews, downloads or remote metadata retrieval, and never uses user input as a filename or network target. Public redirects preview the full destination, with direct mode limited to explicitly trusted HTTPS domains. User links do not convey authorization.
- URLs are intentionally restricted to unambiguous HTTP(S) ASCII DNS names without credentials, IP literals, explicit ports, control bytes, local/reserved suffixes or IDN representations. Normal DNS names may nevertheless resolve to private addresses or redirect elsewhere. No malware/reputation verification or browser destination guarantee is claimed.
- SQL uses parameterized MySQLi execute_query calls and least-privilege database credentials. Data is encoded for HTML output. Restrictive CSP, frame denial, no-referrer, no-store, MIME protection, HTTPS enforcement and HSTS protect normal application responses. No external JS/CDN/analytics connections.
- All mutations use POST with session-bound CSRF tokens. Public creation, report submission, first-time setup, and admin login require a single-use expiring image CAPTCHA. The local GD CAPTCHA is intentionally simple and can be solved by OCR/automation: it is defense in depth, not a bot-proof challenge. For high-risk public production use, add an accessible, independently assessed CAPTCHA/anti-abuse service at the edge; if users cannot solve the image they can contact the administrator.
- Rate counters are database backed, per IP and global, fixed-window, and atomic under InnoDB row locking. Login also has a per-account window. Counter hits expire logically and are cleaned by maintenance. Reauthentication and admin writes are throttled. Fixed-window limits permit boundary bursts; quotas and account throttling can cause denial of service. Add infrastructure protection, monitoring and recovery. Public form GETs and general PHP/DB connections still need edge rate limiting.
- Passwords use PHP password_hash (Argon2id when available, bcrypt otherwise); 14–72 bytes. Login errors are generic, but differing hash algorithms may create timing differences. Server-side idle and absolute timeouts plus session versioning enforce password changes and revoked moderator access.
- Single owner role administers security settings, permanent erasure, exports and moderator management. Moderators manage link status and reports. Sensitive owner actions require password and current TOTP if enrolled. TOTP is optional; it uses Sodium-encrypted secrets and an atomic monotonically increasing replay counter. No public reset route. Owner MFA should be enabled before production. Recovery requires authorized offline database intervention.
- Report approvals only disable links. Owner-reviewed permanent deletion blanks the destination but reserves the alias. Audit entries retain IDs/action types, not raw passwords, tokens, or visitor addresses. Admin export has formula-prefix neutralization and is limited to 10,000 rows.
- Analytics store aggregate opens and daily totals, not visitor identities. Security buckets and IP blocks use keyed digests, not raw addresses. IP digests are pseudonymous, not anonymous; shared NATs and proxy settings affect fairness. Web server/CDN logs may still capture addresses, paths and referrers.
- No random short URL should be treated as a secret or authentication credential. Do not store confidential URL query parameters. No automatic phishing reputation verification. Approved domains can contain unsafe content or open redirects: allowlist only domains whose content and redirection behavior you trust. Keep direct redirects disabled otherwise.

## Remaining limitations

No software can guarantee zero vulnerabilities. This package requires runtime lint, functional and DB concurrency tests, configuration review, operational controls and independent security assessment before unrestricted public deployment. No CAPTCHA provider integration or automatic malware scanning is included. Backups are performed via cPanel/database tools, not a web-accessible DB dump. A database outage fails closed. Large tables may need indexes or archival jobs as scale grows. Audit logs do not store a row for every throttled request; daily aggregates count rate and IP denials without exposing IPs. Admin list caps (200 domains, accounts, blocks visible, 50 per paginated list), fixed-window rate limits, and bounded exports are deliberate MVP limits.

Report issues privately through [Website](https://websecurityinsights.my.id/), [LinkedIn](https://www.linkedin.com/in/maloyroyorko/) or [GitHub](https://github.com/Maloyroyorko).

## References
- PHP MySQLi prepared statements: https://www.php.net/manual/en/mysqli.quickstart.prepared-statements.php
- OWASP Authentication Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html
- OWASP Session Management Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
