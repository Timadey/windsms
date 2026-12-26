# windsms transactional emails

Designed 26 Dec 2026 from the windsms brand page, the phone mockups and the brand kit (branch brand-kit-cujdc4). For the dev session to build after the mobile-first rebuild. Approved by Timothy on 26 Dec. 26 Dec: delivery report numbers redone after his note that the stat cards looked off-brand.

## How it is built
- Every email is a Notification extending `App\Notifications\BrandedEmail`; tests read the real output in `tests/Feature/Emails`.
- Where the app works differently from the design notes below, the "Built differently" list at the end says how.
- Set `ADMIN_NOTIFY_EMAIL` or the two team emails are only logged.

## What's here
- `emails/<id>.html` and `<id>.dark.html`: each email rendered with sample data (light, and dark as Apple Mail / Outlook.com draw it).
- `emails/<id>.txt`: plain-text version with sample data.
- `images/`: PNGs for email (SVG doesn't show in Gmail or Outlook). Copy to `public/brand/email/` in the app.
- `laravel/resources/views/emails/layouts/windsms.blade.php`: shared layout (header, card, footer, dark-mode CSS, Outlook fixes).
- `laravel/resources/views/emails/<id>.blade.php`: HTML body per email, `@extends` the layout.
- `laravel/resources/views/emails/text/<id>.blade.php`: plain-text view per email.
- `index.html`: the tap-through preview page. Generator scripts: `build.py`, `spec.py` (content), `page.py`.

To change copy, edit `spec.py` and run `python3 build.py <out> && python3 page.py <out>`.

## How to wire them
- Notifications: `(new MailMessage)->subject(...)->view(['emails.<id>', 'emails.text.<id>'], [...vars])`. Mailables: `content: new Content(view: 'emails.<id>', text: 'emails.text.<id>', with: [...])`.
- Pass every variable as a ready-formatted string: money as `₦10,000.00` (add a `naira()` helper), counts as `1,200`, dates in Africa/Lagos like `26 Dec 2026, 9:20 AM`, and absolute URLs (`route(..)`/`url(..)`).
- `firstName`: first word of the user's name.
- Approx message count = amount / promo price per page, rounded, formatted.
- Queue everything except the email code and password reset, which should go out straight away (sync or a high-priority queue).
- From: `windsms <hello@windsms.com>`, reply-to `support@windsms.com` (assumed; set by `MAIL_FROM_ADDRESS` and `MAIL_REPLY_TO_ADDRESS`). MAIL_MAILER is `log` in .env.example; a real provider plus SPF/DKIM/DMARC on windsms.com is needed before launch.
- Team emails go to a config address, e.g. `ADMIN_NOTIFY_EMAIL`.
- Blade: the CSS contains `@media`, which Blade leaves alone. Don't run the views through a CSS inliner that strips `<style>`: the dark-mode and phone rules live there; everything else is already inline.

## The emails

### Needed for launch

| id | Laravel class | Sent when | To | Sending | Variables |
|---|---|---|---|---|---|
| verify-code | VerifyEmailCode (Notification) | Sign-up, "Resend code", and when they change their email address | The person signing up | Send straight away (sync, or a high-priority queue) | $code, $expiresMinutes, $firstName |
| welcome | WelcomeEmail (Notification, replaces WelcomeMail) | Right after the email code is confirmed (the existing SendWelcomeEmail listener on Verified) | The new user | Queued | $dashboardUrl, $firstName |
| password-reset | ResetPasswordLink (via ResetPassword::toMailUsing in Fortify) | "Forgot password" form | Anyone who asks for a reset on the forgot-password page | Send straight away | $expiresMinutes, $firstName, $resetUrl |
| password-changed | PasswordChanged (Notification) | Password updated in settings, or after a reset | The account owner | Queued | $changedAt, $firstName, $forgotUrl |
| topup-received | WalletTopUpReceipt (Mailable) | Paystack's webhook confirms the payment and the wallet is credited (never from the redirect) | The account owner | Queued | $amountCredited, $approxMessages, $fee, $firstName, $newBalance, $newCampaignUrl, $paidAt, $paymentMethod, $reference, $totalPaid |
| campaign-paused-balance | CampaignPausedLowBalance (Notification) | SendCampaignSms pauses a campaign because the wallet ran out | The campaign owner | Queued, once per pause | $amountNeeded, $balance, $campaignName, $firstName, $remainingCount, $sentCount, $topupUrl, $totalCount |
| campaign-paused-senderid | CampaignPausedSenderId (Notification) | SendCampaignSms pauses a campaign because its sender ID is no longer approved | The campaign owner | Queued, once per pause | $campaignName, $firstName, $route, $senderId, $senderIdsUrl |
| campaign-report | CampaignDeliveryReport (Notification) | A campaign finishes sending and delivery reports settle (6 hours after the last message suggested) | The campaign owner | Queued | $awaitingCount, $awaitingPct, $campaignName, $checkingCount, $cost, $deliveredCount, $deliveredPct, $failedCount, $failedPct, $firstName, $refundedAmount, $reportUrl, $route, $sentAt, $totalCount |
| refund-added | FailedMessagesRefunded (Notification) | The networks confirm the last failed messages of a campaign and the refunds land in the wallet | The campaign owner | Queued, once per campaign (batch the refunds) | $campaignName, $failedCount, $firstName, $newBalance, $refundAmount, $reportUrl |
| senderid-received | SenderIdSubmitted (Notification) | Sender ID request submitted | The person who requested it | Queued | $contactsUrl, $firstName, $senderId |
| senderid-approved | SenderIdApproved (Notification) | Admin approves it (Admin\SenderIdController@approve) | The person who requested it | Queued | $firstName, $newCampaignUrl, $senderId |
| senderid-rejected | SenderIdRejected (Notification) | Admin rejects it with a reason (Admin\SenderIdController@reject) | The person who requested it | Queued | $firstName, $reason, $senderId, $senderIdCreateUrl |
| webhook-switched-off | WebhookSwitchedOff (Notification) | A customer's webhook endpoint has only failed for 5 days | The endpoint's owner | Queued, once each time it is switched off | $address, $days, $developersUrl, $firstName |
| balance-changed | BalanceChanged (Notification) | An admin adds to or deducts from a customer's balance | The customer | Queued | $changedAt, $firstName, $intro, $newBalance, $reason, $title, $walletUrl |
| admin-balance-changed | BalanceChangedByAdmin (Notification to the admin address) | The same | windsms admins | Queued, every time | $adminUrl, $rows, $title |
| admin-senderid-review | NewSenderIdForReview (Notification to the admin address) | A customer submits a sender ID | windsms admins (config value, e.g. ADMIN_NOTIFY_EMAIL) | Queued | $adminUrl, $customerEmail, $customerName, $pendingCount, $purpose, $senderId, $submittedAt |
| admin-payment-disputed | PaymentDisputed (Notification to the admin address) | Paystack reports a disputed top up, and the customer is frozen | windsms admins | Queued, once per dispute | $adminUrl, $amount, $balance, $customerEmail, $customerName, $disputeCount, $dueAt, $open, $paidAt, $paidWith, $reference |
| admin-operations-alert | OperationsAlert (Notification to the admin address) | A supplier balance is low, many messages fail, campaigns are stuck, or background work has stopped | windsms admins | Straight away, not queued: the worker may be what has stopped. Each problem again after 12 hours at most, in production only | $adminUrl, $heading, $issues |
| admin-supplier-cost | SupplierCostChanged (Notification to the admin address) | The cost-check job sees a supplier charging a different price on a route | windsms admins | Queued, once per change | $adminUrl, $customerPrice, $markup, $newCost, $newPrice, $oldCost, $route, $source, $supplier |

### Can wait

| id | Laravel class | Sent when | To | Sending | Variables |
|---|---|---|---|---|---|
| low-balance | LowWalletBalance (Notification) | Balance drops below a threshold (₦1,000 suggested). Once, then not again until they top up above it | The account owner | Queued | $approxMessages, $balance, $firstName, $scheduledAt, $scheduledCost, $scheduledName, $settingsUrl, $topupUrl |
| topup-not-completed | TopUpNotCompleted (Notification) | transactions:mark-abandoned marks a pending top-up abandoned (after 60 minutes) | The account owner | Queued | $amount, $firstName, $reference, $startedAt, $topupUrl |
| import-finished | ContactImportFinished (Notification) | ImportSubscribersJob finishes (the notify call is already stubbed there) | The person who uploaded the file | Queued | $duplicateCount, $firstName, $groupName, $groupUrl, $importedCount, $invalidCount, $skippedCount |
| email-changed | EmailAddressChanged (Notification, sent to the OLD address) | Email changed in profile settings | The old email address | Queued | $changedAt, $firstName, $newEmail, $oldEmail |
| two-factor-changed | TwoFactorChanged (Notification) | Two-step sign-in turned on or off (Fortify TwoFactorAuthenticationEnabled / Disabled events) | The account owner | Queued | $changedAt, $firstName, $securityUrl, $state |
| new-sign-in | NewSignIn (Notification) | Sign-in from a browser or device not seen before | The account owner | Queued | $device, $firstName, $forgotUrl, $location, $signedInAt |

### Subjects and build notes

- **verify-code**: "482913 is your windsms code" (preview line: "Enter it to confirm your email. It works for 15 minutes."). Replace Fortify's verify-link email. Store a hashed 6-digit code with an expiry (15 min suggested), allow about 5 tries, throttle resends to one a minute.
- **welcome**: "Welcome to windsms, Bisi" (preview line: "Three quick steps and your first campaign is on its way."). The current WelcomeMail promises 10 free SMS units. This version drops that line until the Naira wallet decides on a welcome credit.
- **password-reset**: "Reset your windsms password" (preview line: "This link works for 60 minutes."). Keep Fortify's token link (60 minutes is Laravel's default, auth.passwords.users.expire).
- **password-changed**: "Your windsms password was changed" (preview line: "If this was you, there's nothing to do."). Fire from UpdateUserPassword and ResetUserPassword (app/Actions/Fortify) or listen for PasswordReset.
- **topup-received**: "₦10,000.00 added to your windsms wallet" (preview line: "That's about 1,590 promo messages. New balance ₦10,000.00."). Same figures as the Top up done screen. Message count uses the promo price per page.
- **campaign-paused-balance**: "New menu alert is paused: your wallet ran out" (preview line: "744 of 1,200 sent. About ₦2,868.24 more finishes it."). Top-up link should come back to the campaign with Resume ready (like "Top up and send" in the mockups).
- **low-balance**: "Your windsms wallet is running light" (preview line: "₦850.00 left, about 135 messages."). Needs a notification setting so people can turn it off.
- **topup-not-completed**: "Your top-up didn't go through" (preview line: "Nothing was added to your wallet. You can try again anytime."). Skip it if they finished another top-up since, so it never lands after a successful payment.
- **campaign-report**: "New menu alert: 1,138 of 1,200 delivered" (preview line: "Your delivery report is ready."). One email per campaign. For recurring campaigns, send one per run only if the user turns that on (default off).
- **refund-added**: "₦239.02 refunded to your windsms wallet" (preview line: "For 38 messages in New menu alert that couldn't be delivered."). Only refunds confirmed failures, never on a guess. If some are confirmed before the delivery report goes out, the report mentions them and this email covers the rest.
- **senderid-received**: "We've got your sender ID request: BisiBakes" (preview line: "We'll check it within 24 to 72 hours.")
- **senderid-approved**: "BisiBakes is approved. You can send now" (preview line: "Your customers will see BisiBakes as the sender."). The bubble text is a fixed example, not their message.
- **senderid-rejected**: "FREEGIFT wasn't approved" (preview line: "Here's why, and how to request one that will work."). The reason is what the admin typed (max 500 characters), so write it to the customer.
- **import-finished**: "Your contacts are in: 1,182 added" (preview line: "18 skipped as duplicates or numbers we could not read."). Only for imports big enough to run in the background. A failed import gets a short "we couldn't read your file" variant.
- **email-changed**: "Your windsms email address was changed" (preview line: "If this was you, there's nothing to do."). Send with Notification::route("mail", $oldEmail).
- **two-factor-changed**: "Two-step sign-in was turned off" (preview line: "A change to how you sign in to windsms.")
- **new-sign-in**: "New sign-in to your windsms account" (preview line: "Chrome on Android, 26 Dec 2026, 11:02 AM."). Needs a known-devices table. Location from IP is approximate, so say so.
- **admin-senderid-review**: "Sender ID to review: BisiBakes" (preview line: "From Bisi Adeyemi. Customer was told 24 to 72 hours."). The 24 to 72 hour promise depends on someone seeing this quickly.
- **admin-supplier-cost**: "Supplier cost changed on Promo: ₦6.55 to ₦6.90" (preview line: "Customer prices have not changed. Confirm in admin."). Matches the agreed markup design: alert the admin, never change prices by itself.

## Open questions (defaults used)
1. Welcome credit: none (Timothy, 26 Dec). Old "10 free SMS units" line removed.
2. Email provider and DNS: needed before launch.
3. From hello@windsms.com, reply-to support@windsms.com.
4. Paused campaign: copy says they top up and tap Resume (no auto-resume).
5. Delivery report: 6 hours after the last message.
6. Email code: 15 minutes, about 5 tries, one resend a minute.
7. Low-balance reminder: after launch, ₦1,000, once per dip, with an opt-out setting.
8. Admin address for the two team emails.

## Built differently
- **verify-code**: also sent when the address is changed in settings. A mail failure is logged and the person can ask again at once; sign-up still works.
- **welcome**: once per person, not again after changing their address.
- **topup-received**: a Notification, not a Mailable. Sent once, when the wallet is credited: by the webhook, or by our own check with Paystack when the customer gets back first. Never on the word of the redirect alone.
- **campaign-paused-balance**: the full cost is set aside before sending, so a campaign never runs out halfway. The email says nothing has gone out yet, and the button to use is Send now. Uses $totalCount, $amountNeeded and $balance; $sentCount and $remainingCount are gone.
- **campaign-report** and **refund-added**: sent by `campaigns:send-emails`, every ten minutes. Repeating campaigns get no report, only refunds. If nothing was sent there is no report either.
- **low-balance**: uses the reminder on the Wallet page. It is off until someone turns it on and picks an amount, so there is no fixed ₦1,000.
- **topup-received** calls the Paystack fee the "Provider fee". Customers are never shown the name Paystack.
- **topup-not-completed**: Paystack is asked first, so a payment we missed is credited instead. One email however many tries, and none after a later payment.
- **import-finished**: not sent. A list is now read, checked and saved while the person watches, so nothing finishes later.
- **email-changed**: only when the old address had been confirmed.
- **two-factor-changed**: "on" is sent when setup is confirmed, not when it is started.
- **new-sign-in**: browsers are recognised by a cookie, so a private window counts as new. No location: finding it means sending customers' IP addresses to another company.
