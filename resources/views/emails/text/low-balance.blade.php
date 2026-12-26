Your wallet is running light
==============================

Hi {!! $firstName !!}, you have {!! $balance !!} left, about {!! $approxMessages !!} promo messages. Top up so your next campaign doesn't stall.

@if(!empty($scheduledName))
{!! $scheduledName !!} is scheduled for {!! $scheduledAt !!} and needs about {!! $scheduledCost !!}.

@endif
Top up: {!! $topupUrl !!}

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
Turn off these reminders: {!! $settingsUrl !!}
