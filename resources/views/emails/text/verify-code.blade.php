Here's your code
==============================

Hi {!! $firstName !!}, enter this code on windsms to confirm your email address.

    {!! $code !!}

It works for {!! $expiresMinutes !!} minutes. Keep it to yourself: windsms will never ask for it on a call or a text.

Didn't try to sign up? You can ignore this email and nothing will happen.

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
