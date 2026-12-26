{!! $amountCredited !!} added
==============================

Hi {!! $firstName !!}, your top-up is in. @if($approxMessages)That's about {!! $approxMessages !!} promo messages. @endif
You're good to go.

Goes into your wallet: {!! $amountCredited !!}
Provider fee: {!! $fee !!}
You paid: {!! $totalPaid !!}
Paid with: {!! $paymentMethod !!}
Date: {!! $paidAt !!}
Reference: {!! $reference !!}
New balance: {!! $newBalance !!}

Start a campaign: {!! $newCampaignUrl !!}

Keep this email as your receipt.

The windsms team

--
Questions? Reply to this email or write to {{ config('mail.reply_to.address') }}.
