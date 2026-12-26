{!! $campaignName !!} has landed
==============================

Hi {!! $firstName !!}, here's how your campaign went.

{!! $deliveredCount !!} of {!! $totalCount !!} delivered
Delivered: {!! $deliveredCount !!}
Awaiting: {!! $awaitingCount !!}
Failed: {!! $failedCount !!}

Sent {!! $sentAt !!} on the {!! $route !!} route. Cost {!! $cost !!}.

@if(!empty($refundedAmount))
{!! $refundedAmount !!} for failed messages is already back in your wallet.

@endif
@if(!empty($checkingCount))
{!! $checkingCount !!} failed {!! $checkingCount === '1' ? 'message is' : 'messages are' !!} still being checked with the networks. Once a failure is confirmed, we refund it to your wallet and email you.

@endif
See the full report: {!! $reportUrl !!}

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
