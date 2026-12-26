{!! $campaignName !!} is paused
==============================

Hi {!! $firstName !!}, it was time to send this campaign, but your wallet doesn't cover it yet, so nothing has gone out. Top up, then tap Send now on the campaign.

People: {!! $totalCount !!}
Most it can cost: {!! $amountNeeded !!}
Wallet balance: {!! $balance !!}

Top up and send: {!! $topupUrl !!}

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
