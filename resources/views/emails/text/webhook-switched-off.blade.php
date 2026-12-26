We stopped sending events to your server
========================================

Hi {!! $firstName !!}, your webhook endpoint has not answered for {{ $days }} days, so we switched it off:

{!! $address !!}

Your messages are still going out as normal. Once your server is working again, switch the endpoint back on from your Developers page.

Open Developers: {!! $developersUrl !!}

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
