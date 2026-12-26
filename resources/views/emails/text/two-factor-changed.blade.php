Two-step sign-in is now {!! $state !!}
==============================

Hi {!! $firstName !!}, two-step sign-in for your windsms account was turned {!! $state !!} on {!! $changedAt !!}.

If this was you, there's nothing else to do.

If it wasn't you, reset your password and write to {{ config('mail.reply_to.address') }}.

Check my security settings: {!! $securityUrl !!}

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
