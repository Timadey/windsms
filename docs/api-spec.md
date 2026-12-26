# windsms developer API spec

Approved by Timothy on 26 December 2026, with every suggested decision. Also kept as the Claude Doc "windsms developer API spec". Phase 1 is built.

Where the build differs from the text below:

- **Address:** the docs and error links use whatever `APP_URL` is, not `windsms.com`.
- **Docs:** Scribe writes the OpenAPI file, the Postman collection and the reference data from the code (`php artisan docs:build`), and they are committed in `resources/docs`. The pages themselves are ours, because Scribe's need scripts from other sites, which our security rules block. A test fails if the reference and the routes differ, so nothing is generated in the Docker build.
- **Idempotency:** only successful answers are kept. A refused request changed nothing, so its key can be used again once the request is fixed.
- **Extra error codes:** `new_account_limit` for the new account limit, and `sender_id_protected` for names that look like a brand.
- **Sender ID blocklist:** built now, not left for later. Admins edit the list in Admin Settings.
- **Test mode:** promotional messages are not held at night, and `from` can be left out before there is any sender ID.
- **Queues:** Redis is already in use. Webhooks have a worker of their own (`api-worker`) instead of Horizon.

## Overview

windsms gets a versioned REST API at `https://windsms.com/api/v1`, documented at `https://windsms.com/docs`, that sends through the same code as the dashboard. A developer signs up, makes a test key, sends a fake SMS in under five minutes, then switches to a live key with no code change but the key.

Principles:

- **One set of rules.** The API calls the same services the dashboard uses: `SingleSmsService` (refactored, see Implementation), `SubmitSmsBatch` and `TrackSmsBatch`, `WalletService` holds, `SmsBillingService::settle`, `PricingService`, `SenderId::allows`, `NigerianPhone`, `SmsText`. Nothing about pricing, refunds, sender IDs or limits is written twice.
- **Fast answers, queued work.** A send returns `202 Accepted` with message ids and the cost within about 300 ms. The queue does the sending and tracking.
- **Safe to retry.** Idempotency keys mean a retried request never sends or charges twice.
- **Standard shapes.** Bearer keys, JSON, cursor pagination, one error object, [Standard Webhooks](https://www.standardwebhooks.com) signatures, IETF `RateLimit-*` headers, OpenAPI 3.1.
- **Additive within v1.** New fields and event types can appear at any time; clients ignore what they don’t know.

Phase 1 covers sending to one or many numbers, price estimates, message status and lists, balance and prices, sender IDs, webhooks, the Developers page and the docs. OTP, campaigns and SDKs are phase 2.

Today `routes/api.php` only holds the Paystack and KudiSMS webhooks, and `bootstrap/app.php` already sets the API prefix to `api/v1`, so the public routes sit beside them.

## Authentication and API keys

Every request sends `Authorization: Bearer <key>` over HTTPS. Keys in a query string are refused with `key_in_url`, so they never land in logs.

| Part | Rule |
| --- | --- |
| Format | `wsk_live_` or `wsk_test_` followed by 40 random base62 characters |
| Shown | Once, at creation, with a copy button. windsms can’t show it again |
| Stored | HMAC-SHA256 of the key with an app secret, unique index for lookup, plus the first 12 and last 4 characters for display |
| Per account | Up to 10 active keys, each with a name (“Production server”, “Staging”) |
| Tracked | `last_used_at`, last IP (the real visitor IP via `UseVisitorAddress`) |
| Revoked | Immediately, from the Developers page. Revoked keys answer `401 key_revoked` |
| Who can make them | Verified email only. Making a live key asks for the password again (Fortify password confirmation) |
| Admin | Admins can see a customer’s keys (prefix only), revoke them, and switch the API off for an account |

Failed authentication is throttled per IP: 20 bad keys a minute from one address gets `429`. Prefixes make leaked keys easy to spot, and later we can join GitHub secret scanning.

### Test mode

A test key runs the whole pipeline but never sends a real SMS and never touches the wallet.

- Test messages always use `FakeSmsProvider`, whatever the admin’s provider settings say.
- No hold, no charge, no refund. The response still shows the cost the live send would have, so developers can check their maths.
- Fake delivery reports arrive like real ones: about half after 10 seconds, the rest after 40. Numbers ending in **99** have the phone off (`undelivered`, reason `phone_off`). Numbers ending in **88** are on Do Not Disturb (`undelivered` on promotional, `delivered` on corporate). These match the fake provider’s existing rules.
- Webhooks fire to the account’s test endpoints, signed the same way.
- Sender IDs that are approved **or pending** work, so developers can build during the 24 to 72 hours windsms takes to approve one (decision 7).
- Test messages don’t count toward the per-number daily cap or the dashboard’s reports, but do count toward rate limits.
- Every object carries `"mode": "test"` or `"mode": "live"`. Test and live data never mix in lists.

Phase 1 gives every key full access to its account. Read-only and send-only scopes can come later without breaking anyone (decision 9).

## Conventions

- **Base URL:** `https://windsms.com/api/v1`. Requests and responses are JSON (`Content-Type: application/json`), UTF-8, field names in `snake_case`.
- **Ids:** public, prefixed ULIDs, never database ids: `msg_…` (message), `snd_…` (one send request), `sid_…` (sender ID), `we_…` (webhook endpoint), `evt_…` (event), `req_…` (request).
- **Times:** ISO 8601 in UTC, for example `2026-12-26T14:31:43Z`.
- **Money:** whole kobo in fields ending `_kobo`, with `"currency": "NGN"` on the parent object. ₦6.55 is `655`.
- **Request id:** every response has `X-Request-Id: req_…`, also inside every error, and the Developers page can look it up.

### Phone numbers

Any common Nigerian format is accepted and read by `NigerianPhone::normalise`: `08031234567`, `8031234567`, `2348031234567`, `+234 803 123 4567`, `+234 (0) 803…`, `00234…`. Responses always give the number in E.164: `+2348031234567`.

A number that isn’t a Nigerian mobile is refused with `invalid_phone_number` and a reason from `NigerianPhone::problem`: `too_short`, `too_long`, `foreign` or `not_mobile`. In a multi-number send the whole request is refused by default and every bad number is listed with its position, so nothing goes out half-done. With `"skip_invalid": true` the good numbers go out and the bad ones come back under `skipped`. Repeated numbers in one request are sent once and counted under `duplicates_removed`.

### Versioning

The version is in the path. Within v1 we only add: new endpoints, optional fields, new event types and new error codes. Removing or renaming anything waits for `/v2`. Before an endpoint is retired its responses carry `Deprecation` and `Sunset` headers for at least six months, and `/docs/changelog` records every change by date.

### Pagination

List endpoints use cursors, built on Laravel’s `cursorPaginate`:

```
GET /v1/messages?limit=50&cursor=eyJpZCI6...
```

```json
{
  "object": "list",
  "data": [ { "id": "msg_01JG..." } ],
  "has_more": true,
  "next_cursor": "eyJpZCI6..."
}
```

`limit` is 1 to 100, default 20. Newest first. Cursors stay stable while new messages arrive, unlike page numbers.

### Idempotency

`POST` requests take an `Idempotency-Key` header of up to 255 characters, such as a UUID or the developer’s own order id.

- The key is kept for 24 hours per account and mode.
- The same key with the same body returns the first response again, with `Idempotent-Replayed: true`. Nothing is sent or charged twice.
- The same key with a different body gets `422 idempotency_key_reused`.
- A second request while the first is still running gets `409 idempotency_key_in_use`, and can retry a second later.
- Only finished answers are stored: a `5xx` lets the client retry with the same key.

Whether the key is required on `POST /messages` is decision 8. The docs and every code example send one either way.

### Rate limits

Limits are per account, so making more keys doesn’t raise them. Suggested starting values (decision 6):

| What | Limit |
| --- | --- |
| `POST /messages` | 10 requests a second, 600 a minute |
| `POST /messages/estimate` | 20 a second |
| Everything else | 20 a second |
| Bad keys from one IP | 20 a minute |

Every response carries `RateLimit-Limit`, `RateLimit-Remaining` and `RateLimit-Reset` (seconds). A `429` also carries `Retry-After`. Laravel’s named rate limiters do the counting, keyed by account id, with Redis as the store once it’s in place.

The existing sending rules still apply on top: the cap of 10 single messages to one number per customer per day (`sms.single_sms_per_number_daily`, decision 2), the 3-page maximum, and the frozen-wallet block during a payment dispute.

### Errors

Every error has one shape:

```json
{
  "error": {
    "type": "invalid_request_error",
    "code": "invalid_phone_number",
    "message": "0803123 is too short to be a Nigerian mobile number.",
    "param": "to[2]",
    "doc_url": "https://windsms.com/docs/errors#invalid_phone_number",
    "request_id": "req_01JG7Z..."
  }
}
```

`code` is stable and safe to branch on. `message` is for people and may change. `param` names the field when there is one. Validation errors with several problems add `"errors": [{ "param", "code", "message" }]`.

| HTTP | `type` | Codes |
| --- | --- | --- |
| 400 | `invalid_request_error` | `invalid_json`, `key_in_url` |
| 401 | `authentication_error` | `missing_api_key`, `invalid_api_key`, `key_revoked` |
| 402 | `balance_error` | `insufficient_balance` (with `balance_kobo` and `required_kobo`), `wallet_frozen` |
| 403 | `permission_error` | `api_disabled`, `email_not_verified`, `live_key_in_browser`, `sender_id_not_approved`, `sender_id_not_corporate` |
| 404 | `not_found_error` | `resource_not_found`, `route_not_found` |
| 409 | `conflict_error` | `idempotency_key_in_use` |
| 422 | `invalid_request_error` | `invalid_phone_number`, `message_too_long`, `message_empty`, `too_many_recipients`, `daily_number_limit`, `route_not_priced`, `idempotency_key_reused`, `validation_failed` |
| 429 | `rate_limit_error` | `rate_limited` |
| 500 | `api_error` | `internal_error` |
| 503 | `api_error` | `service_unavailable` |

An exception handler for `api/v1/*` (beside the existing one in `bootstrap/app.php`) turns `ValidationException`, `InsufficientBalanceException`, `WalletFrozenException`, `ThrottleRequestsException` and `ModelNotFoundException` into this shape. The service exceptions that carry plain sentences today get typed exceptions with codes, so the dashboard and the API show the same words.

## Phase 1 endpoints

| Method and path | What it does |
| --- | --- |
| `POST /v1/messages` | Send one text to one or many numbers |
| `POST /v1/messages/estimate` | Pages, encoding and cost, without sending |
| `GET /v1/messages/{id}` | One message and its status |
| `GET /v1/messages` | List messages, filtered and paginated |
| `GET /v1/balance` | Wallet balance and held amount |
| `GET /v1/pricing` | Price per page on each route |
| `GET /v1/sender-ids` | The account’s sender IDs |
| `GET /v1/sender-ids/{id}` | One sender ID |
| `POST /v1/sender-ids` | Ask for a new sender ID |
| `GET, POST /v1/webhook-endpoints` | List or add webhook endpoints (see Webhooks) |
| `GET, PATCH, DELETE /v1/webhook-endpoints/{id}` | Read, change or remove one |
| `POST /v1/webhook-endpoints/{id}/test` | Send a test event |

### Send messages: `POST /v1/messages`

```bash
curl https://windsms.com/api/v1/messages \
  -H "Authorization: Bearer wsk_test_..." \
  -H "Idempotency-Key: 7d1f3c2e-order-1042" \
  -H "Content-Type: application/json" \
  -d '{
    "from": "Kadunafoods",
    "to": ["08031234567", "+234 802 123 4567"],
    "text": "Your order 1042 is on its way.",
    "route": "corporate",
    "reference": "order-1042"
  }'
```

| Field | Type | Notes |
| --- | --- | --- |
| `to` | string or array | One number, or up to 1,000 (decision 1) |
| `text` | string | Up to 3 pages, counted by `SmsText`: 160 GSM characters for one page, 153 per page after; 70 and 67 with any other character |
| `from` | string | An approved sender ID. Optional on promotional when the admin has set a shared sender ID; required on corporate, which needs corporate approval |
| `route` | string | `promotional` (default) or `corporate`. Corporate reaches DND numbers and is for OTPs and alerts |
| `reference` | string | The developer’s own id, up to 64 characters, returned on every message and webhook |
| `skip_invalid` | boolean | Default `false`. See Phone numbers |

Response, `202 Accepted`:

```json
{
  "id": "snd_01JG7Z4Q...",
  "object": "send",
  "mode": "test",
  "route": "corporate",
  "from": "Kadunafoods",
  "pages": 1,
  "encoding": "gsm",
  "recipients": 2,
  "duplicates_removed": 0,
  "skipped": [],
  "price_per_page_kobo": 595,
  "total_kobo": 1190,
  "currency": "NGN",
  "balance_after_kobo": 48810,
  "messages": [
    { "id": "msg_01JG7Z4R...", "to": "+2348031234567", "status": "queued", "cost_kobo": 595 },
    { "id": "msg_01JG7Z4S...", "to": "+2348021234567", "status": "queued", "cost_kobo": 595 }
  ],
  "created_at": "2026-12-26T14:31:43Z"
}
```

The full cost is held from the wallet before the response, in one `WalletService::hold`, so the answer is final about money: either everything is queued and held, or nothing is and the error says why (`insufficient_balance`, `wallet_frozen`, `sender_id_not_approved`, `daily_number_limit`). Each message is then charged when delivered or unconfirmed, and refunded to the wallet only once it is confirmed failed or undelivered, exactly as `SmsBillingService::settle` does for the dashboard.

### Estimate: `POST /v1/messages/estimate`

Same body as a send. Returns `pages`, `encoding`, `characters`, `characters_left_on_page`, `recipients`, `price_per_page_kobo`, `total_kobo` and whether the balance covers it. Sends nothing and holds nothing.

### Message object: `GET /v1/messages/{id}`

```json
{
  "id": "msg_01JG7Z4R...",
  "object": "message",
  "mode": "live",
  "send_id": "snd_01JG7Z4Q...",
  "reference": "order-1042",
  "to": "+2348031234567",
  "from": "Kadunafoods",
  "route": "corporate",
  "text": "Your order 1042 is on its way.",
  "pages": 1,
  "encoding": "gsm",
  "status": "delivered",
  "failure_reason": null,
  "cost_kobo": 595,
  "billing": "charged",
  "currency": "NGN",
  "created_at": "2026-12-26T14:31:43Z",
  "sent_at": "2026-12-26T14:31:45Z",
  "delivered_at": "2026-12-26T14:31:58Z"
}
```

| `status` | Meaning | Internal state | Money |
| --- | --- | --- | --- |
| `queued` | Waiting to go to the supplier | log `pending`, batch `queued` | Held |
| `sending` | With the supplier, or the supplier’s answer is not in yet | batch `submitting` or `uncertain` | Held |
| `sent` | Accepted by the supplier, waiting for the network | log `sent`, no delivery status, or `checking` | Held |
| `delivered` | The phone got it | `delivered` | Charged |
| `undelivered` | The network gave up (phone off for days, DND on promotional, number not in use) | `undelivered` | Refunded |
| `failed` | The supplier refused it, or never confirmed it, so it was not resent | log `failed` | Refunded |
| `unconfirmed` | No final report within 72 hours | `unconfirmed` | Charged (decision 10) |

`billing` is `held`, `charged`, `refunded`, or `none` in test mode. `failure_reason` is a stable code mapped from `CampaignLog::failureReason()`: `dnd`, `phone_off`, `invalid_number`, `number_not_in_use`, `sender_id_rejected`, `duplicate`, `not_sent`, `not_delivered`.

### List: `GET /v1/messages`

Filters: `status`, `to` (any format), `reference`, `send_id`, `route`, `created_after`, `created_before`. Paginated as in Conventions. Only messages sent through the API by this account in the key’s mode are listed; dashboard and campaign messages stay out of phase 1.

### Balance: `GET /v1/balance`

```json
{ "object": "balance", "balance_kobo": 48810, "held_kobo": 1190, "currency": "NGN", "frozen": false, "low_balance_alert_kobo": 50000 }
```

`held_kobo` is money set aside for messages still waiting for a result. Top-ups stay in the dashboard through Paystack, where the Paystack fee is shown to the customer as the Provider fee.

### Pricing: `GET /v1/pricing`

```json
{ "object": "pricing", "currency": "NGN", "routes": { "promotional": { "price_per_page_kobo": 655 }, "corporate": { "price_per_page_kobo": 595 } } }
```

From `PricingService::all()`. A route with no price set yet shows `null`, and sends on it fail with `route_not_priced`.

### Sender IDs

`GET /v1/sender-ids` lists them with `id`, `name`, `status` (`pending`, `approved`, `rejected`), `corporate` (true once approved for corporate), `rejection_reason`, `created_at`, `approved_at`. It also returns `shared_sender_id`, the name promotional messages use when `from` is left out.

`POST /v1/sender-ids` takes `name` (up to 11 letters, numbers and spaces) and `purpose` (up to 500 characters), and goes through `SenderIdService::createSenderIdApplication`, so the team gets the same review email and the customer the same confirmation. It returns `201` with `"status": "pending"` and `"review_time": "24 to 72 hours"`. The existing limit of 10 requests an hour applies. A `sender_id.approved` or `sender_id.rejected` webhook follows.

## Webhooks

windsms posts events to the developer’s server as they happen, signed to the [Standard Webhooks](https://www.standardwebhooks.com) spec so ready-made libraries in PHP, JavaScript, Python, Go and others can check them.

### Endpoints

Each account can have up to 5 endpoints per mode, made on the Developers page or with `POST /v1/webhook-endpoints`:

```json
{ "url": "https://shop.example.com/hooks/windsms", "events": ["message.delivered", "message.undelivered", "message.failed"], "description": "Order updates" }
```

The response includes `secret` (`whsec_` plus 32 random bytes in base64) once. It can be rotated later; the old secret keeps working for 24 hours so the developer can switch without missing events. `events` defaults to all. An endpoint can be switched off and on with `PATCH`.

Live endpoints must use `https`. Before every delivery the address is resolved and refused if it points at a private, loopback, link-local or Cloudflare-internal address, and redirects are not followed, so nobody can use windsms to reach our own network.

### Events

| Event | When |
| --- | --- |
| `message.sent` | The supplier accepted the message |
| `message.delivered` | The phone got it, and it was charged |
| `message.undelivered` | The network gave up, and it was refunded |
| `message.failed` | The supplier refused it or never confirmed it, and it was refunded |
| `message.unconfirmed` | No final report within 72 hours |
| `sender_id.approved` | windsms approved a sender ID (also when corporate approval is added) |
| `sender_id.rejected` | windsms rejected one, with the reason |
| `balance.low` | The balance fell below the customer’s own alert level |
| `wallet.frozen` | Sending is paused while a payment dispute is looked at |
| `wallet.unfrozen` | Sending is back on |

### Payload and signature

```http
POST /hooks/windsms HTTP/1.1
Content-Type: application/json
webhook-id: evt_01JG7Z9A...
webhook-timestamp: 1767105118
webhook-signature: v1,K5oZfzN95Z9UVu1EsfQmfVNQhnkZ2pj9o9NDN/H/pI4=
User-Agent: windsms-webhooks/1

{
  "id": "evt_01JG7Z9A...",
  "type": "message.delivered",
  "mode": "live",
  "created_at": "2026-12-26T14:31:58Z",
  "data": { "object": "message", "id": "msg_01JG7Z4R...", "status": "delivered", "reference": "order-1042" }
}
```

`data` is the full object as the API would return it at that moment. The signature is HMAC-SHA256, with the secret, over `{webhook-id}.{webhook-timestamp}.{raw body}`, base64-encoded and prefixed `v1,`. During a secret rotation two signatures are sent, separated by a space. Receivers should refuse timestamps more than 5 minutes old.

### Delivery and retries

- A `2xx` within 10 seconds counts as delivered. Anything else, or a timeout, is retried.
- Retries follow the Standard Webhooks schedule: right away, then after 5 seconds, 5 minutes, 30 minutes, 2 hours, 5 hours, 10 hours and 10 hours, about 27 hours in all.
- Delivery is at least once. Receivers deduplicate on `webhook-id`.
- Order is not guaranteed. A later status never moves back: if `message.delivered` arrives before `message.sent`, receivers keep `delivered`. The docs give the order `queued, sending, sent` then one of the final states.
- After 5 days of nothing but failures the endpoint is switched off and the customer gets an email, using the existing transactional email layout.
- The Developers page lists every delivery with its status code, a short piece of the response and the time taken, and has a Resend button. `POST /v1/webhook-endpoints/{id}/test` sends a `webhook.test` event.

Webhooks go out from their own queue, so a slow customer server never holds up sending.

## Developers page and docs

### Developers page in the dashboard

A new **Developers** item in the dashboard menu, at `/developers`, built with the same Inertia and React components and mobile-first layout as the other pages. A Test and Live switch at the top changes everything below it.

1. **Get started:** shown until the first request. Three steps: make a test key, copy the curl example with the key already in it, see the message appear in the request log below. Links to the quickstart in the docs.
2. **API keys:** name, mode, `wsk_live_a1b2…wxyz`, created, last used and from where, Revoke. New key opens a sheet that shows the key once with a copy button and a “I’ve saved it” check before it closes.
3. **Webhooks:** endpoints with their events and health (last delivery, failures today), reveal and rotate secret, Send test event, and a list of recent deliveries with Resend.
4. **Request log:** the last 30 days of API requests: time, method, path, status, key, IP, time taken and request id, with filters for errors only and by key. Opening one shows the request and response bodies with phone numbers masked to `+234803***4567` and nothing from the `Authorization` header (decision 11).
5. **Usage:** messages sent through the API today and this month, and what they cost, from the wallet entries.

Admins get an API column on the customer pages from the new admin overview: keys (prefixes only), last API use, requests today, and a switch to turn the API off for that account.

### Docs at /docs

The docs live inside the app at `windsms.com/docs`, public with no sign-in, and are generated from the code with [Scribe](https://scribe.knuckles.wtf/laravel) so they can’t drift from the routes.

- **Generated parts:** Scribe reads the `api/v1` routes, the FormRequest rules, and short `@group`, `@bodyParam` and `@response` notes on each controller, and builds the endpoint pages, an OpenAPI 3.1 file at `/docs/openapi.yaml` and a Postman collection at `/docs/collection.json`.
- **Examples:** copy-ready curl, PHP, JavaScript and Python for every endpoint (Scribe’s `example_languages`), each sending an `Idempotency-Key`.
- **Try it:** each endpoint has Scribe’s Try it out box. It sends from the browser, so the API answers it only from the `windsms.com` origin and only with a test key; a live key there gets `live_key_in_browser`, so nobody pastes a live key into a web page by mistake.
- **Written pages:** Quickstart (first SMS in five minutes), Authentication and keys, Test mode and magic numbers, Phone numbers, Pricing and refunds (pages, encoding, held then charged or refunded, unconfirmed after 72 hours), Sender IDs (24 to 72 hour review, corporate approval), Webhooks with verification code in four languages, Errors (every code as an anchor that `doc_url` links to), Rate limits, Idempotency, Changelog.
- **Look:** the windsms brand kit (colours, wordmark, Kito) on Scribe’s Elements or default theme, light and dark.
- **Build:** `php artisan scribe:generate` runs in the Docker build, so every deploy ships matching docs, and CI fails if the OpenAPI file doesn’t validate.

A separate `docs.windsms.com` can come later if the docs outgrow the app; the same OpenAPI file moves with them.

## Implementation and scaling

### Reusing the send path

`SingleSmsService::sendSingleSms` today holds the cost, checks the per-number cap, writes one `SmsBatch` and one `CampaignLog`, then runs `SubmitSmsBatch::dispatchSync`. It is split in two:

1. **`prepare()`** does everything up to the dispatch for one or many numbers: price from `PricingService::requirePricePerPage`, provider from `SmsService::resolveProvider`, one `WalletService::hold` for the whole send, the per-number cap for each number, and one `SmsBatch` per supplier chunk (`maxBatchSize`: 500 on SMSLive247, 100 on KudiSMS promotional, 1 on KudiSMS corporate) with its `CampaignLog` rows, all in one transaction.
2. The **dashboard** keeps sending synchronously on the batch it gets back, so its screens don’t change. The **API** dispatches `SubmitSmsBatch` to a queue and answers `202`.

From there nothing is new: `SubmitSmsBatch` claims the batch and checks `SenderId::allows` again, `TrackSmsBatch` polls, the KudiSMS webhook pushes reports, `DeliveryTracker` records them, and `SmsBillingService::settle` charges or refunds. Uncertain batches are still never resent.

One behaviour needs a decision: `SubmitSmsBatch` only retries a refused batch for campaigns, because a late OTP is useless. API messages follow that rule unless Timothy decides otherwise (decision 4).

### Events into webhooks

`DeliveryTracker::accepted`, `failed` and `apply`, `SmsBillingService::settle`, `SenderIdService` approve and reject, `WalletService::remindIfLow`, and the dispute freeze and unfreeze each fire a Laravel event after commit, such as `MessageStatusChanged`. One listener writes a `webhook_events` row and queues a delivery per matching endpoint. Messages sent from the dashboard fire the same events, so a later phase can send them to webhooks too.

### New tables

| Table | Holds |
| --- | --- |
| `api_keys` | user, name, mode, hash (unique), prefix, last four, last used at and IP, revoked at |
| `api_requests` | request id, user, key, method, path, status, IP, ms, masked bodies, created at. Pruned after 30 days |
| `idempotency_keys` | user, mode, key, body hash, status, response, locked until, created at. Unique on user, mode and key. Pruned after 24 hours |
| `webhook_endpoints` | user, mode, url, encrypted secret and previous secret, events, enabled, failing since |
| `webhook_events` | public id, user, mode, type, payload, created at |
| `webhook_deliveries` | event, endpoint, attempt, status code, response excerpt, ms, next attempt at, delivered at |

Existing tables gain: `sms_batches.source` (`dashboard`, `campaign`, `api`), `sms_batches.api_key_id`, and on `campaign_logs` a `public_id` ULID, `reference`, `is_test` and `api_key_id`, with an index on `user_id, is_test, id` for the list endpoint. `users` gains `api_disabled_at`.

### Test mode inside the same tables

Test messages use the same `SmsBatch` and `CampaignLog` rows with `is_test = true`, `provider = 'fake'` and `billing_status = 'none'`, so the real pipeline runs end to end. To keep them out of money and reports:

- `SmsService::provider('fake')` stays allowed in production for test batches only.
- `prepare()` skips the wallet hold, and `settle()` skips rows with `billing_status = 'none'`.
- A default scope hides `is_test` rows from every existing query: dashboard, single SMS list, admin overview, campaign reports, the per-number cap and `SupplierCostMonitor`. Tests prove the admin totals ignore them.

### Queues and scale

Everything runs on the `default` database queue today. With the API:

| Queue | Work | Order |
| --- | --- | --- |
| `sms-urgent` | API corporate sends (OTPs, alerts) | 1 |
| `sms-api` | API promotional sends | 2 |
| `sms-tracking` | `TrackSmsBatch` checks | 3 |
| `webhooks` | Webhook deliveries | 4 |
| `sms-campaigns` | `SendCampaignSms` and campaign batches | 5 |
| `default` | Emails and everything else | 6 |

Workers listen in that order, so a 50,000-person campaign never delays an OTP. Moving the queue and rate limiter to Redis with Laravel Horizon is recommended before launch: the database queue works for a start but locks under load. The request itself only validates, holds and inserts, so it stays fast, and more workers can be added in Coolify as volume grows. Corporate sends through KudiSMS go one number per supplier call, so a 1,000-number corporate send is 1,000 calls; their rate limit is not known yet and should be asked.

### Build order for phase 1

1. Keys, auth middleware, request id, request log and the error handler.
2. The `prepare()` split, `POST /messages`, estimate, status and list, with test mode and idempotency.
3. Balance, pricing and sender IDs.
4. Events, webhook endpoints and deliveries with retries.
5. The Developers page and the admin API column.
6. Scribe docs at `/docs` with the written pages.
7. Feature tests for every error code, idempotent replays, a test send end to end with fake reports and webhooks, and on SQLite and Postgres as the security branch did.

Nothing goes live without Timothy’s yes, and the work stays on a branch until he merges it.

## Phase 2

- **OTP:** `POST /v1/otp` sends a code on the corporate route from a template, `POST /v1/otp/{id}/verify` checks it, with expiry, tries and resend limits handled by windsms.
- **Campaigns and contacts:** create, schedule, pause and report on campaigns, and manage contacts and groups, through the same `CampaignService` and `SendCampaignSms`.
- **SDKs:** PHP with a Laravel notification channel, JavaScript and TypeScript, and Python, generated from the OpenAPI file and published to Packagist, npm and PyPI. Each sends idempotency keys and checks webhook signatures for you.
- **More sending options:** `send_at` for scheduled sends, a different text for each number in one request, a `callback_url` on one message.
- **Keys:** read-only and send-only scopes, and IP allowlists per key.
- **Wider view:** dashboard and campaign messages in the API’s lists and webhooks, delivery statistics, a public status page, and `docs.windsms.com` if the docs grow.

Before the API opens widely, the sender ID brand blocklist from the security review should land, because the API makes misuse of a look-alike name faster.

## Decisions

Timothy agreed to every suggestion below on 26 December 2026, so these are the rules phase 1 builds to.

| # | Decision | Suggested |
| --- | --- | --- |
| 1 | Most numbers in one request | 1,000. Bigger lists go through campaigns in phase 2 |
| 2 | The cap of 10 single messages to one number a day | Keep it for API sends on both routes |
| 3 | Promotional API sends outside 8am to 8pm Lagos time (campaigns already keep to those hours) | Hold them and send at 8am, status `queued` with `scheduled_for`. Corporate always goes at once |
| 4 | Retry an API message the supplier refused | Retry promotional for up to 15 minutes. Never retry corporate, since a late OTP is useless |
| 5 | Who gets live keys | Any verified account at once, as first campaigns don’t wait for approval, with up to 10,000 API messages in the 24 hours after the first live key, then no limit. An admin can lift it sooner (was 1,000 a day for 7 days; loosened so people can start without friction) |
| 6 | Rate limits | 10 sends a second and 20 other requests a second per account |
| 7 | Pending sender IDs in test mode | Allow them |
| 8 | `Idempotency-Key` on sends | Optional, but in every example and SDK |
| 9 | Key permissions | Full access in phase 1, scopes in phase 2 |
| 10 | Messages with no final report after 72 hours | Charged, as today, and said plainly in the docs |
| 11 | Request log | 30 days, with bodies kept 7 days and numbers masked |
| 12 | API address | `windsms.com/api/v1` now (the app is at sms.timothyadeleke.com today), `api.windsms.com` later on the same app |
