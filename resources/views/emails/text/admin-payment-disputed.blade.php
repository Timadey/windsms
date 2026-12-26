{!! $open ? 'A payment is disputed' : 'A payment was taken back' !!}
==============================

{!! $customerName !!} asked their bank to take back a top up. Their wallet is frozen: they can't send or top up, and their campaigns are paused.

Customer: {!! $customerName !!} ({!! $customerEmail !!})
Amount: {!! $amount !!}
Payment: {!! $reference !!}
Paid: {!! $paidAt !!}, {!! $paidWith !!}
@if ($dueAt && $open)
Respond by: {!! $dueAt !!}
@endif
Left in their wallet: {!! $balance !!}
Disputes so far: {!! $disputeCount !!}

@if ($open)
Respond in the Paystack dashboard within 16 hours. That is the limit for Nigerian businesses. With no answer it counts as accepted, and Paystack takes the full amount from your payouts.
@else
This dispute is already closed, so there is nothing to respond to. The money has gone back to the customer.
@endif

See it in admin: {!! $adminUrl !!}
