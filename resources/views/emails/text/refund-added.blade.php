{!! $refundAmount !!} is back in your wallet
==============================

Hi {!! $firstName !!}, {!! $failedCount !!} {!! $failedCount === '1' ? 'message' : 'messages' !!} from {!! $campaignName !!} couldn't be delivered, and the networks have now confirmed it. We've put the money back in your wallet.

Campaign: {!! $campaignName !!}
Failed messages: {!! $failedCount !!}
Refunded: {!! $refundAmount !!}
New balance: {!! $newBalance !!}

Most failures are numbers that are switched off, no longer in use, or on Do Not Disturb for promo messages. The report shows the reason for each one.

See which numbers failed: {!! $reportUrl !!}

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
