Your password was changed
==============================

Hi {!! $firstName !!}, the password for your windsms account was changed on {!! $changedAt !!}.

If this was you, there's nothing else to do.

If it wasn't you, reset your password now and write to us at {{ config('mail.reply_to.address') }} so we can secure your account.

Reset my password: {!! $forgotUrl !!}

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
