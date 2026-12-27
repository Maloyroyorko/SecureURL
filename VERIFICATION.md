# Build verification

Static source/lexical checks only, not PHP lint or runtime evidence.

- PASS: admin.php lexical scan
- PASS: admin.php balanced punctuation
- PASS: captcha.php lexical scan
- PASS: captcha.php balanced punctuation
- PASS: config.php lexical scan
- PASS: config.php balanced punctuation
- PASS: functions.php lexical scan
- PASS: functions.php balanced punctuation
- PASS: index.php lexical scan
- PASS: index.php balanced punctuation
- PASS: install.php lexical scan
- PASS: install.php balanced punctuation
- PASS: login.php lexical scan
- PASS: login.php balanced punctuation
- PASS: logout.php lexical scan
- PASS: logout.php balanced punctuation
- PASS: redirect.php lexical scan
- PASS: redirect.php balanced punctuation
- PASS: report.php lexical scan
- PASS: report.php balanced punctuation
- PASS: router.php lexical scan
- PASS: router.php balanced punctuation
- PASS: tests.php lexical scan
- PASS: tests.php balanced punctuation
- PASS: config has no default secrets
- PASS: DB helper parameterizes operations
- PASS: no dynamic SQL from HTTP parameters
- PASS: no outbound destination network calls
- PASS: no shell execution/eval in app
- PASS: admin auth before POST dispatch
- PASS: admin sensitive changes require reauthentication
- PASS: public creation requires CAPTCHA and CSRF
- PASS: report path requires CAPTCHA and CSRF
- PASS: login requires CAPTCHA and account throttle before password check
- PASS: installer locked transactionally
- PASS: direct redirect gated by trusted HTTPS policy and validation
- PASS: report approval only disables; public never deletes
- PASS: unique alias and transactional counters
- PASS: no dependency on caller Host/forwarded headers
- PASS: all credit backlinks included
- PASS: CSP no unsafe-inline or eval
- PASS: route blocks source and local router

PHP CLI, MySQL/MariaDB, and Apache are not available in this build environment. PHP syntax lint, PHP unit tests, database tests, HTTP smoke tests, concurrency tests, and independent security assessment remain pending.

JavaScript checks executed:
- PASS: Node syntax checks for qrcode.js and script.js.
- PASS: three local QR construction smoke tests, including longer configured URLs; no decoder or browser round-trip was run.

## Repository documentation revision

The original v2.0.0 static and JavaScript checks above refer to the release-candidate source. The repository update adds an original SVG logo, a file-only hosting guide, and a local Web Crypto setup utility. The .htaccess file now also denies accidental access to the offline key helper and repository logo. Verification of the deployment instructions on a real cPanel installation remains pending.
