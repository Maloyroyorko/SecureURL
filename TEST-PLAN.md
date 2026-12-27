# Release acceptance checklist

Run only against your own dedicated local or authorized staging installation. Use synthetic destinations and credentials. Do not use production data. A release is not production-verified until all gates pass.

| Gate | Expected result |
|---|---|
| PHP lint and tests.php | Every file parses; all cases pass |
| Dedicated DB tests.php --db | Parameterized CRUD, alias uniqueness, expiry and sequential rate ceiling pass |
| Fresh install | No default admin, wrong/absent token rejected, one owner only even if setup requests overlap |
| Configuration | No private file served, HTTPS required, production mode rejects HTTP |
| Anonymous creation | No login; valid CAPTCHA and CSRF required; clean route and local QR/copy work |
| CAPTCHA | Incorrect, expired, repeated, array and wrong-purpose answers fail |
| URL validation | Unsupported schemes, userinfo, port/IP literal, local suffixes and control characters refused |
| Link lifecycle | Create, search, disable, enable unexpired, edit forces disable, owner erase reserves alias |
| Deletion and abuse | Anonymous reports do not alter the link; approve disables; reject leaves it unchanged |
| Authentication | Wrong username/password/CAPTCHA denied; correct credentials enter admin console |
| Authorization | Signed-out visitors cannot access admin; moderator cannot alter settings, export, erase or manage admins |
| Session | Successful login refreshes ID, logout POST invalidates, password change/revocation invalidate previous sessions |
| TOTP | Enroll, login, fail incorrect code and replay, require second factor for sensitive changes, disable after reauthentication |
| Rate limiting | Set low thresholds, submit synthetic successful/failed requests; excess receives 429; repeat simultaneous test requests from own local client below a window boundary, and verify number allowed never exceeds configured ceiling |
| Domain policy | Block existing link; allowlist-only rejects unlisted hosts; preview always used for untrusted destinations; allow + direct setting permits trusted HTTPS redirect only |
| IP block | Add a spare authorized local test client IP, requests refused, remove block restores access |
| Privacy | Analytics show opens, not destination clicks; report text escaped; no raw IP or authentication secrets in app logs |
| CSV | Owner reauthentication required; output capped and formula-like input neutralized |
| Maintenance | Expired destination erased; alias still reserved; old rows pruned; audit entry created |
| UI | Mobile widths, keyboard navigation, dark/light, admin tables, QR download and report form usable |
| Backup | Restore a private backup in a separate environment, including secret-key handling |

The image CAPTCHA is not a substitute for true bot mitigation; public production deployment needs infrastructure filtering and an accessible alternative.
