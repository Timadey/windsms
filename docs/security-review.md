# windsms security review

Reviewed: `origin/main` (4a7a865) and `origin/homepage-redesign` (3153851), 26 Dec 2026. Read-only review of the code, plus `composer audit` and `npm audit` on the lock files. Nothing was run against live services or servers.

**Overall:** the core money paths are well built. The Paystack webhook checks its signature, top-ups are credited once (atomic status flip inside a transaction), the redirect never credits, and the wallet debits with a single conditional `UPDATE` so two sends can't spend the same naira. Every campaign, contact, group, sender ID and payment route checks ownership. I found no SQL injection, no stored XSS, and no admin route left open. The real risks are outdated packages, account-takeover gaps around email/password changes, SMS abuse controls, and a few deploy settings.

Severity: **Critical** (fix before launch, direct loss) · **High** (fix before launch) · **Medium** (fix soon after, or before if cheap) · **Low** (hardening).

---

## Ranked findings

| # | Severity | Finding |
|---|---|---|
| 1 | High | Outdated PHP and JS packages with known advisories |
| 2 | High | No spam/abuse controls on sending (content, volume, new accounts) |
| 3 | High | Sender IDs aren't unique across customers, so one customer can claim another's brand name |
| 4 | Medium | Email can be changed without the password, which leads to full account takeover from a stolen session |
| 5 | Medium | Changing or resetting the password doesn't sign out other sessions |
| 6 | Medium | Real visitor IP may not reach Laravel behind Coolify's proxy, which breaks every rate limit (verify) |
| 7 | Medium | Paystack webhook body is logged in full, before the signature check, to a file |
| 8 | Medium | Paystack and KudiSMS secrets default to empty in docker-compose; webhook check should fail closed |
| 9 | Medium | Scheduled/recurring campaigns keep sending under a sender ID that was later rejected, deleted or lost corporate approval |
| 10 | Medium | No security headers (clickjacking, HSTS, nosniff, CSP) |
| 11 | Medium | Emails go to the log by default (`MAIL_MAILER=log`), so reset links and codes would sit in Coolify logs |
| 12 | Low | `is_admin` is mass-assignable on User |
| 13 | Low | Single SMS has no rate limit and no length cap |
| 14 | Low | Spreadsheet import can exhaust memory (wide rows / huge cells) |
| 15 | Low | KudiSMS callback secret travels in the URL; callbacks unthrottled and can trigger refunds |
| 16 | Low | Password rule is only "8 characters" |
| 17 | Low | Seeder creates `test@example.com` / `password`, verified |
| 18 | Low | `LIKE` searches don't escape `%` and `_` |
| 19 | Low | Vite dev server on the VPS dev site may be publicly reachable (verify) |

---

## 1. High: outdated packages with known advisories

**Where:** `composer.lock`, `package-lock.json`.

`composer audit` reports 141 advisories across 23 packages. The ones that matter here:

- `laravel/framework` v12.36.0: CRLF injection in the default `email` validation rule (fixed 12.60.0), DoS via crafted JSON body and via huge numeric exponents (fixed 12.74.0). Also a token-guard auth bypass (fixed 12.68.0). windsms doesn't use token auth, but update anyway.
- `symfony/http-foundation` 7.3.5: "Crafted multipart requests make FileBag create uploaded files that point to any server file" (CVE-2026-149603, fixed 7.4.27). The contacts import reads uploaded files and shows the raw cell text back on the review screen, so this could leak lines of server files. I haven't confirmed exploitability, but treat it as reachable. Also PATH_INFO authorization bypass (CVE-2025-64500, fixed 7.3.7).
- `symfony/mime` / `symfony/mailer`: CRLF header injection via `Address`, and memory/CPU DoS from crafted headers (fixed 7.4.27).
- `laravel/serializable-closure` 2.0.6: deserialization if APP_KEY leaks (fixed 2.0.16).
- `guzzlehttp/guzzle` 7.10.0: host-check bypass and proxy-header issues (fixed 7.19.1). Used for Paystack, SMS and AI calls.
- `league/commonmark` 2.7.1: XSS and DoS issues (fixed 2.10.1+). Only used for Laravel's markdown mail layout with your own templates, so low exposure.
- `laravel/fortify` 1.31.2: login throttle bypass via collation-ignored characters (fixed 1.45.0), and login timing reveals registered emails (fixed 1.44.0).

`npm audit` reports 19 (3 critical, 11 high). Most are build-time only (vite, rollup, tar, postcss), and the production image deletes `node_modules`. `axios` ships to the browser and has many advisories.

**Fix:** `composer update` (stay on Laravel 12.x latest, Fortify latest), then `npm update` and `npm audit fix`, run the 184 tests, rebuild. Add `composer audit` and `npm audit --omit=dev` to CI so this doesn't drift again.

## 2. High: no spam or abuse controls on sending

**Where:** `app/Services/CampaignService.php` (createCampaign), `app/Services/SingleSmsService.php`, `app/Http/Requests/StoreCampaignRequest.php`.

**What an attacker could do:** sign up, verify an email, top up with a stolen or throwaway card, and blast phishing ("Your GTBank account is locked, visit …") to thousands of numbers under the shared windsms sender ID or a lookalike. Nothing checks message content, links, or how much a brand-new account sends. In Nigeria this gets the sender ID and your supplier account blocked, and NCC complaints land on windsms.

**Fix (pick a launch set):**
- Hold a new account's first campaign (or any campaign over N recipients, say 500) for admin review before it sends. A `needs_review` status before `processing` works with the existing flow.
- Daily caps per account that grow with history (e.g. 1,000 messages/day for the first week).
- Flag messages that contain links, bank names, "OTP", "verify", "BVN", "account suspended", and send those to review.
- Block or review messages with URL shorteners (bit.ly, tinyurl…).
- Log who sent what (already in `campaign_logs`), and add an admin "suspend account" switch that stops queued batches.

## 3. High: sender IDs aren't unique across customers

**Where:** `app/Http/Requests/StoreSenderIdRequest.php:22` (unique per `user_id` only), `app/Http/Controllers/Admin/SenderIdController.php:36` (approve).

**What an attacker could do:** request "GTBank", "MTN" or a real customer's approved sender ID. Only the admin's eye stops it, and the admin page doesn't show that someone else already holds that name.

**Fix:** in the admin list and approve action, show other accounts that requested or hold the same sender ID (case-insensitive, ignoring spaces) and refuse approval when another account already has it approved, unless the admin confirms. Keep a small blocklist of bank, telco and government names that always need proof of ownership. Ask for a letter of authorisation in the request form for brand names (suppliers want this anyway).

## 4. Medium: email change without the password leads to account takeover

**Where:** `app/Http/Controllers/Settings/ProfileController.php:33` and `app/Http/Requests/Settings/ProfileUpdateRequest.php`.

**What an attacker could do:** anyone with a stolen session (shared computer, cookie theft) changes the email to theirs, confirms it, then uses "forgot password" to take the account and its wallet. The old address is told, which helps, but the takeover is already done.

**Fix:** require `current_password` when `email` changes (add `'current_password' => ['required_with:email', 'current_password']` only when the email differs, or put the email change on its own form behind `password.confirm`). Better still: keep the old email active until the new one is confirmed with the 6-digit code.

## 5. Medium: password change and reset don't sign out other sessions

**Where:** `app/Http/Controllers/Settings/PasswordController.php:33`, `app/Actions/Fortify/ResetUserPassword.php`; no `auth.session` middleware in `bootstrap/app.php` / `routes/web.php`.

**What an attacker could do:** someone already signed in on another device stays signed in after the owner changes the password because of the "new sign-in" email.

**Fix:** add `\Illuminate\Session\Middleware\AuthenticateSession::class` (alias `auth.session`) to the authenticated route groups, and call `Auth::logoutOtherDevices($validated['password'])` in `PasswordController::update`. With `auth.session` on, the reset flow invalidates other sessions too, because Fortify rotates the password hash.

## 6. Medium: real visitor IP may not reach Laravel (verify)

**Where:** `bootstrap/app.php:22` (`trustProxies(at: '*', headers: HEADER_X_FORWARDED_PROTO)`), `docker-compose.yml` `TRUSTED_PROXY: cloudflare`.

**Why it matters:** every rate limit (login 20/min per IP, forgot password 5/min per IP, login per email+IP) keys on `$request->ip()`. The serversideup image's `cloudflare` mode trusts `CF-Connecting-IP` only when the connecting address is a Cloudflare range. On Coolify, Traefik sits in between, so nginx sees Traefik's Docker IP, may not rewrite the address, and every visitor shares one IP. Then one person can lock everyone out of login, and per-IP limits stop nothing.

**Fix:** after deploy, log in from two networks and check `request()->ip()` (e.g. temporary `Log::info` or the "new sign-in" record). If it shows a 10.x/172.x address, set nginx `set_real_ip_from` to the Docker network too, or trust Traefik in Laravel with `trustProxies(at: '<docker subnet>', headers: X_FORWARDED_FOR | X_FORWARDED_PROTO)`. Also make sure the origin only accepts traffic from Cloudflare, so nobody can spoof `CF-Connecting-IP` by hitting the server directly.

## 7. Medium: Paystack webhook body logged in full, before the signature check

**Where:** `app/Http/Middleware/VerifyPaystackWebhook.php:14`, `config/logging.php` channel `paystack` (single file `storage/logs/paystack.log`).

**What an attacker could do:** anyone on the internet can POST any size of body to `/api/v1/webhooks/paystack/subscription`, and it is written to disk before the signature is checked, so they can fill the disk. Real webhooks put customer emails, card BIN/last4, Paystack `authorization_code` (reusable with your secret key to charge the card) and IPs into a plain file. On Docker that file is also lost on every redeploy, so it doesn't serve its replay purpose.

**Fix:** move the log line after `hash_equals` succeeds. Store only `event`, `reference`, `amount`, `status`, and the signature check result, not the raw body. If you want replays, save verified payloads in a `paystack_events` table (unique on `data.id`), with `authorization` and `customer` stripped. Add `throttle:60,1` on the webhook route.

## 8. Medium: Paystack and KudiSMS secrets default to empty; webhook check should fail closed

**Where:** `docker-compose.yml:30,33` (`${PAYSTACK_SECRET_KEY:-}`, `${KUDISMS_WEBHOOK_SECRET:-}`), `VerifyPaystackWebhook.php:21-23`.

**What an attacker could do:** if the Paystack secret is ever missing, `hash_hmac` runs with an empty key, so anyone can compute a valid signature and send fake `charge.success` events. A matching pending reference would then credit a wallet. KudiSMS already fails closed (returns 404 when its secret is empty). Paystack doesn't.

**Fix:** in the middleware, `abort(500)` (and log an error) when `config('services.paystack.secret')` is empty. In compose, use `${PAYSTACK_SECRET_KEY:?}` so a deploy without it refuses to start (the same for `KUDISMS_WEBHOOK_SECRET` if KudiSMS is live).

## 9. Medium: scheduled campaigns keep a sender ID that was later revoked

**Where:** `app/Console/Commands/ProcessRecurringCampaigns.php:33`, `app/Jobs/SendCampaignSms.php` (plan), `app/Jobs/SubmitSmsBatch.php` (uses `batch->sender_id` as stored).

**What an attacker could do:** schedule a campaign a week out under an approved sender ID. If the admin later rejects or deletes it (e.g. it turned out to be someone else's brand), or removes corporate approval, the campaign still sends under it.

**Fix:** in `SendCampaignSms::plan()`, before `holdCampaign`, check the sender ID is still approved for that user (and still `corporate_approved_at` for the corporate route; `SenderId::SHARED` always passes). If not, pause the campaign and email the owner. Same check in `SubmitSmsBatch::handle` for batches already queued.

## 10. Medium: no security headers

**Where:** no header middleware in `bootstrap/app.php`. I didn't check whether the serversideup nginx config adds any, so verify with `curl -I` on the dev site.

**What an attacker could do:** frame the dashboard on another site and trick a signed-in customer into clicking "Send" or "Top up" (clickjacking). No HSTS means the first visit can be downgraded to http.

**Fix:** a small middleware on the `web` group that sets `X-Frame-Options: DENY` (or CSP `frame-ancestors 'none'`), `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, and `Strict-Transport-Security: max-age=31536000; includeSubDomains` when the request is secure. A full CSP can come later; Vite and Inertia need a nonce setup (`Vite::useCspNonce()`).

## 11. Medium: emails go to the log by default

**Where:** `docker-compose.yml:37` (`MAIL_MAILER: ${MAIL_MAILER:-log}`), `LOG_CHANNEL: stderr`.

**What an attacker could do:** if production launches before the mail provider is set, every password reset link and 6-digit code is printed into the container logs. Anyone with Coolify access (or a log shipper) can take any account.

**Fix:** use `${MAIL_MAILER:?}` in compose so a production deploy can't start without a real mailer, or refuse to boot when `app.env=production` and `mail.default=log`.

## 12. Low: `is_admin` is mass-assignable

**Where:** `app/Models/User.php:30`.

Nothing passes request data straight into `User::create/update` today. Every path uses validated arrays, so this isn't exploitable now. But one future `$user->update($request->all())` would let anyone make themselves admin.

**Fix:** remove `is_admin` from `$fillable` and set it with `forceFill` in the one place admins are made (the migration uses a query builder, so it is unaffected).

## 13. Low: single SMS has no rate limit and no length cap

**Where:** `routes/web.php:95` (no throttle), `app/Http/Requests/StoreSingleSmsRequest.php:42` (`'message' => 'required|string'`).

**What an attacker could do:** harass one number with hundreds of messages a minute (they pay, but the victim suffers and your sender reputation drops). Very long text is charged and may be cut by the supplier.

**Fix:** `->middleware('throttle:30,1')` on `single-sms.store`, add `StoreCampaignRequest::fits(...)` to `message`, and cap messages to the same number per day (e.g. 10).

## 14. Low: spreadsheet import can exhaust memory

**Where:** `app/Services/ContactReader.php:149-150`.

Rows are capped at 20,000, but every cell of every row is kept in memory, and a 5 MB `.xlsx` decompresses to far more (a row can have 16,384 columns, and shared strings can be huge). One upload can push a PHP worker to its memory limit; 20 uploads a minute per user ties up workers.

**Fix:** keep only the first ~20 columns per row (`array_slice($row->toArray(), 0, 20)`), cut each cell to 200 characters, and stop when the total cell count passes a limit. Also cap `contacts.*.name` at 100 characters in `ContactImportController::store` (currently unbounded).

## 15. Low: KudiSMS callback secret in the URL; callbacks can trigger refunds

**Where:** `routes/api.php:11`, `app/Http/Controllers/KudiSmsWebhookController.php`.

The secret appears in Cloudflare/nginx access logs. Anyone who learns it can mark messages "undelivered", which refunds them. A user who sees the secret could refund their own sent messages.

**Fix:** add `throttle:120,1`, and before refunding on a callback, confirm with KudiSMS's status API (or only accept callbacks from KudiSMS's IPs if they publish them). Rotate the secret if it ever shows up in a log you share.

## 16. Low: password rule is only 8 characters

**Where:** `app/Actions/Fortify/PasswordValidationRules.php` uses `Password::default()`, never configured.

**Fix:** in `AppServiceProvider::boot`: `Password::defaults(fn () => Password::min(10)->uncompromised())`.

## 17. Low: seeder creates a known login

**Where:** `database/seeders/DatabaseSeeder.php:22` (`test@example.com` / `password`, verified).

If `db:seed` ever runs in production (by hand, or if the image's autorun seeds; I haven't verified serversideup's defaults), there is a ready-made login. **Fix:** guard it with `if (app()->environment('local'))`.

## 18. Low: `LIKE` searches don't escape wildcards

**Where:** `app/Http/Controllers/CampaignController.php:29`, `app/Http/Controllers/TagController.php:79`, `app/Services/SingleSmsService.php:102`.

This isn't SQL injection (values are bound), and it's scoped to the user's own rows. `%` and `_` just act as wildcards, and a long `%_%_%` pattern can make slow queries. **Fix:** escape with `str_replace(['\\','%','_'], ['\\\\','\%','\_'], $search)` and cap search length at 100.

## 19. Low: Vite dev server on the dev site (verify)

The dev site on the VPS (port 6990) runs in dev mode. Several current Vite advisories allow reading files or running code through a network-exposed dev server. **Fix:** make sure Vite's port (5173) is bound to localhost or firewalled, and that the dev site serves built assets (`npm run build`) when it's reachable from the internet.

---

## Checked and fine

- **Paystack:** HMAC-SHA512 with `hash_equals`; amount ≥ expected and currency NGN checked; credited once through `UPDATE … WHERE status != completed` inside a transaction; the callback/redirect only redirects and never credits; the status page re-verifies with Paystack's API.
- **Wallet:** hold is one conditional `UPDATE` (no double spend); capture and release check held funds; campaign hold is locked and idempotent; settle is locked per batch, and each message moves from `held` once; campaign planning uses a cache lock; batches are claimed atomically and never retried blind.
- **Authorization/IDOR:** campaigns (show, sent, report, resend, restart), contacts, groups, sender IDs, top-ups, single SMS history and search, drafts and imports are all scoped to the user. Tag, sender ID and subscriber IDs in requests are validated with `exists … where user_id`.
- **Admin:** behind `admin` and `admin.two-factor` middleware; secrets masked on the settings page; hidden fields keep 2FA secrets out of Inertia props.
- **Auth:** login throttled per email+IP and per IP; 2FA throttled; email code hashed with HMAC, 5 tries per code, one email a minute; reset requests throttled; new-device email; email change notifies the old address.
- **XSS:** no `dangerouslySetInnerHTML` except the Fortify QR SVG; HTML emails use `{{ }}`; `{!! !!}` only in plain-text email parts. **SQL:** no raw input in SQL (raw fragments use integers or bindings).
- **AI mixer:** no URL fetching (no SSRF); prompt marks the message as data; output is filtered to keep the same placeholders, numbers and links; throttled 10/min.
- **Config:** `APP_DEBUG=false` in compose; `.env` excluded from the image and git; secure session cookie; Redis and Postgres have passwords and aren't exposed; healthchecks present; the serversideup image runs as `www-data`.

## Not verified

- Whether serversideup's nginx adds any security headers, and how it handles real IPs behind Traefik (items 6, 10).
- Whether the Symfony FileBag advisory is reachable through Laravel's upload handling (item 1). Updating removes the question.
- `MtnSmsProvider` (session-cookie based) was only skimmed; it looks unused in production.

---

# Verification of branch `security-hardening` (d9d7753)

Checked read-only on 26 Dec 2026 against the 19 findings above. Commits: 22c863c (packages), 01b4209 (Paystack key), 3a68451 (accounts, sessions, headers), 9147488 (sender IDs, limits). `composer audit` and `npm audit` on the new lock files: **0 advisories**. I couldn't run the test suite here, because the new lock needs PHP 8.4.1 and this machine has 8.3. The dev session reports 22 new tests passing on Postgres.

| # | Finding | Status | Where |
|---|---|---|---|
| 1 | Outdated packages | **Fixed** | 22c863c: Laravel 12.78, Fortify 1.45, http-foundation 7.4.27, Guzzle 7.19.1; npm clean |
| 2 | Spam / abuse controls | **Partly fixed, rest is Timothy's decision** | 9147488: throttles on campaign send (20/min), single SMS (30/min), sign-ups, AI mixer (100/day). First-campaign review, daily caps and link/bank-word flags are left for Timothy |
| 3 | Sender IDs not unique | **Partly fixed** | 9147488 `SenderIdService::approveSenderId`, `SenderId::approvedElsewhere`: approval refused if another account holds the name (case and spaces ignored). No brand blocklist or proof-of-ownership yet |
| 4 | Email change without password | **Fixed** | 3a68451 `ProfileUpdateRequest`: `current_password` required when the email changes |
| 5 | Password change keeps other sessions | **Fixed** | 3a68451 `bootstrap/app.php` `authenticateSessions()`; also covers password reset |
| 6 | Real visitor IP behind Coolify | **Not fixed, more urgent now** | `trustProxies` unchanged. The new per-IP limits (sign-up 20 per 10 min, reset 5/min) would apply to everyone at once if all visitors share Traefik's IP |
| 7 | Paystack webhook logging | **Partly fixed, against Timothy's rule** | 01b4209 `VerifyPaystackWebhook`: now logs only after the signature check (good), but it **removes** `data.authorization`, `data.customer`, `data.ip_address`, `data.log` and re-encodes the JSON. Timothy asked to keep the format and fields and mask sensitive values in place |
| 8 | Empty Paystack secret | **Fixed** | 01b4209: refuses with 503 when the key is empty; currency now required |
| 9 | Revoked sender IDs keep sending | **Fixed** (one gap) | 9147488: checked when planning, before each batch, on restart and on test send; held money refunded. Gap: the campaign pauses silently, without emailing the owner |
| 10 | Security headers | **Fixed** | 3a68451 `SecurityHeaders`: CSP with nonce, X-Frame-Options, nosniff, Referrer-Policy, HSTS. Checked: Paystack checkout still works (Inertia XHR then `location`), fonts are local, the inline theme script has its nonce |
| 11 | Emails to log by default | **Fixed** | 01b4209: `MAIL_MAILER` required in compose |
| 12 | `is_admin` mass-assignable | **Fixed** | 3a68451 `User::$fillable` |
| 13 | Single SMS limits | **Mostly fixed** | 9147488: 30/min and the same length cap as campaigns. No per-number daily cap |
| 14 | Spreadsheet memory | **Fixed** | 9147488 `ContactReader`: 50 columns, 200 characters a cell, 100 MB unpacked limit |
| 15 | KudiSMS callback | **Not fixed** | No throttle, no status check before refund; only a deploy note |
| 16 | Password rule | **Left for Timothy** | Still 8 characters; the leaked-password check is on his list |
| 17 | Seeder test login | **Fixed** | 3a68451 `DatabaseSeeder`: skipped in production |
| 18 | `LIKE` wildcards | **Partly fixed** | 9147488: searches capped at 100 characters; `%` and `_` still not escaped |
| 19 | Vite dev server | **Not checked** | Server setup, not code. Check on the VPS |

## New issues in the fixes

1. **Paystack log doesn't follow Timothy's rule** (Medium, `app/Http/Middleware/VerifyPaystackWebhook.php`). Fix: log `$request->getContent()` as before (after the signature check), with values replaced in place: `data.authorization.authorization_code` → `"****"` + last 4, `data.authorization.signature` → `"****"`, `data.customer.email` → masked (`t***@gmail.com`), `data.customer.phone` → masked, `data.ip_address` → masked last octet. Keep every key and the order. Update `test_only_genuine_webhooks_are_logged_and_without_card_or_customer_details` to check masked values instead of missing keys.
2. **The per-IP limits depend on item 6** (High until checked). If `request()->ip()` is the proxy's address in production, one busy minute blocks all sign-ups and password resets for everyone. Check after the first deploy, before announcing.
3. **Silent pause on revoked sender** (Low, `app/Jobs/SendCampaignSms.php` plan). Email the owner (the same kind of notice as `CampaignPausedLowBalance`), so they know why the campaign stopped.
4. **PHP version** (Low, `composer.json`): it still says `"php": "^8.2"`, but the new lock needs 8.4.1 (Symfony 8 packages). The Docker image is 8.4, so production is fine. Set `"php": "^8.4"` (or `config.platform.php`), so nobody installs on 8.3 and gets a broken vendor folder.

Nothing else in the diff opens a new hole that I could see. The sender ID check uses a bound value, the error-message filter (`Controller::reason`) stops internal errors reaching customers, and `URL::forceRootUrl` stops forged reset links.
