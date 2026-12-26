# Deploying on Coolify

`docker-compose.yml` runs five containers:

| Service | What it does |
|---|---|
| `app` | The website (Nginx and PHP with OPcache), on port 8080 inside the stack |
| `worker` | Sends campaigns and emails |
| `api-worker` | Tells customers' servers about their messages (webhooks), and helps with login codes |
| `scheduler` | Scheduled and repeating campaigns, delivery checks, reports. Only ever run one |
| `postgres` | The database, saved in the `postgres-data` volume |
| `redis` | Waiting jobs, sessions and cache, saved in the `redis-data` volume |

Only `app` is reachable from outside, through Coolify's proxy. Each deploy updates the database and Laravel's caches
before the new version starts.

## First deploy

1. In Coolify, add a resource from the GitHub repository. Choose branch `main` and build pack **Docker Compose**, with
   `/docker-compose.yml` as the file.
2. Set the domain of `app` with the port on the end, for example `https://example.com:8080`. The port only tells
   Coolify where to send visitors; they still use the normal address.
3. Fill in the environment variables:

   | Variable | Value |
   |---|---|
   | `APP_KEY` | Required. Make one with `php artisan key:generate --show` |
   | `APP_URL` | Required. The public address without the port, for example `https://example.com` |
   | `MAIL_FROM_ADDRESS` | Required. Who emails come from, for example `hello@example.com` |
   | `MAIL_REPLY_TO_ADDRESS` | Required. Where customers' replies go, for example `support@example.com`. Also shown on the Contact, Terms and Privacy pages, so it must be a mailbox someone reads |
   | `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY` | From Paystack. Without the secret key every payment message from Paystack is refused |
   | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | `MAIL_MAILER` is required: `smtp`. With `log`, sign-up codes and password links are only written to the logs, where anyone who can read them could take over an account |
   | `AI_PROVIDER`, `COHERE_API_KEY`, `OPENAI_API_KEY`, `GEMINI_API_KEY`, `COHERE_MODEL`, `OPENAI_MODEL`, `GEMINI_MODEL` | Optional. The AI mixer is easier to set up in Admin Settings, which needs no redeploy. These are used for anything left blank there |
   | `ADMIN_NOTIFY_EMAIL` | Who hears about new sender IDs, disputed payments and urgent problems: a low supplier balance, many failed messages, stuck campaigns or stopped background work. Set it: a dispute has to be answered within 16 hours, and without this no email is sent |
   | `KUDISMS_WEBHOOK_IPS` | Optional. Addresses KudiSMS's delivery updates may come from, separated by commas. See below |

   Coolify makes up the two `SERVICE_PASSWORD_*` values itself. Don't change the Postgres one after the first deploy:
   Postgres only reads it when its volume is new.

   **Keep a copy of `APP_KEY` somewhere safe.** Supplier keys in the admin settings and two-step sign-in are locked with
   it, and can't be read without it.
4. Deploy.
5. In Admin Settings, enter the **shared sender ID**: the name promo messages go out under for customers without their
   own. Register it with the promotional supplier first, or every message sent under it fails and is refunded. While it
   is blank, customers can only send with their own approved sender ID. Register those with the supplier before you
   approve them, too.

## Cloudflare

1. Add an `A` record for the domain pointing at this server, with the orange cloud on.
2. Under SSL/TLS, set the mode to **Full (strict)**. On "Flexible" the site gets stuck redirecting to itself.
3. If Coolify can't get its certificate with the orange cloud on, switch the record to grey, deploy, then switch it back.
4. Leave Bot Fight Mode off, or it may block Paystack's payment messages. Top-ups would then only show once the customer
   comes back to the site.
5. Add the records your email provider gives you (SPF, DKIM and DMARC) as grey-cloud records, or emails go to spam.

## After the first deploy

- **Make yourself an admin.** Sign up on the site, then run this in the `app` container's terminal:

  ```
  php artisan tinker --execute="App\Models\User::where('email', 'you@example.com')->update(['is_admin' => true]);"
  ```

- **Set the prices.** In the app, open SMS pricing (admin) and enter what each route costs you and your markup. Nothing
  can be sent on a route until it has a price.
- **Paystack webhook:** set it to `https://<your domain>/api/v1/webhooks/paystack/subscription`.
- **Disputed payments:** when Paystack reports one, the customer's wallet is frozen and `ADMIN_NOTIFY_EMAIL` is told.
  Respond in the Paystack dashboard within 16 hours or it counts as accepted. Unfreeze the customer in the app, under
  Payment disputes (admin). If you lose the dispute, the same
  screen can take what is left of that payment out of their wallet. Unfreezing on its own doesn't change their balance.
- **KudiSMS delivery updates:** KudiSMS doesn't sign them or publish its addresses. After the first one arrives, look for
  "KudiSMS callback received" in the `app` logs, ask KudiSMS to confirm that address is theirs and fixed, then set
  `KUDISMS_WEBHOOK_IPS` to it. From then on, knowing the secret web address isn't enough to fake an update. If they
  change address, updates stop and the logs say "refused: address not allowed".
- **Visitors' addresses:** the limits on sign-ups and password resets count each visitor's own address, which the app takes
  from Cloudflare. To check it, use "Forgot password" on Wi-Fi six times in a minute, until it says you're going too fast.
  Straight after, it should still work from a phone on mobile data. If it doesn't, visitors are being counted together.
- **Backups:** set up a daily backup of `postgres` in Coolify, stored away from this server, and try restoring one.
  It holds customers' balances. If Coolify shows no backup option for this database, sort that out before real
  customers pay in.
- **Real SMS:** `SMS_FAKE` is `true`, so nothing reaches real phones and customers would pay for messages that never
  arrive. Before opening to customers, add the supplier key in the admin settings, set `SMS_FAKE` to `false` and redeploy.

## Trying it on your own machine

Put `APP_KEY`, `APP_URL`, `MAIL_MAILER=log`, `MAIL_FROM_ADDRESS`, `MAIL_REPLY_TO_ADDRESS`, `SERVICE_PASSWORD_POSTGRES`, `SERVICE_PASSWORD_REDIS` and `SESSION_SECURE_COOKIE=false` in a
file outside the project, publish the port of `app` in an override file, then:

```
docker compose --env-file <file> -f docker-compose.yml -f <override> up --build
```

## The developer API

- The API is at `APP_URL/api/v1` and its docs at `APP_URL/docs`. Both follow `APP_URL`.
- API keys are stored as hashes made with `APP_KEY`, and webhook secrets are encrypted with it. Changing `APP_KEY` stops every customer's key.
- Check that `api-worker` is running after a deploy. It is a second queue worker, so a customer's slow server never holds up sending.
- To stop one customer: Admin, Customers, open them, then **Switch the API off** or revoke a key. Their messages waiting to go out are refunded.
- New API customers can send 10,000 live messages in the 24 hours after their first live key, then there is no limit (`new_account` in `config/api.php`). The same place has **Lift the new account limit**.
- Names of banks, networks and agencies cannot be requested as sender IDs. The list is in Admin Settings, under **Protected sender names**.
- After changing an endpoint, run `php artisan docs:build` and commit `resources/docs`. A test fails if they are out of step.

## Changing a customer's balance

- Admin, Customers, open them, then **Change balance**. It asks for the admin's password and a new code from their authenticator app every time.
- The customer sees "Credited by admin" or "Debited by admin" with the reason in their wallet history, and gets an email. `ADMIN_NOTIFY_EMAIL` gets one too.
- Nobody can change their own balance, or deduct more than is there.
- One change can be up to ₦500,000, and one admin can change ₦1,000,000 in 24 hours. The limits are in `config/wallet.php`, not in Admin Settings, so someone who gets into an admin account cannot raise them.
- Admin, **Balance Changes** is the record of all of them. The database refuses to edit or delete a line, and lines stay when an account is deleted.
