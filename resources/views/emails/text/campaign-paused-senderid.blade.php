{!! $campaignName !!} is paused
==============================

Hi {!! $firstName !!}, it was time to send this campaign, but the sender ID {!! $senderId !!} isn't approved for the {!! $route !!} route any more. Nothing has gone out and you haven't been charged.

To send it, make the campaign again with a sender ID that is approved. If this one is approved again, just open the campaign and tap Send now.

See your sender IDs: {!! $senderIdsUrl !!}

Think this is a mistake? Reply to this email and tell us more.

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
