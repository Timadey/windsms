New sender ID to review
==============================

Sender ID: {!! $senderId !!}
Customer: {!! $customerName !!} ({!! $customerEmail !!})
Submitted: {!! $submittedAt !!}
Waiting in total: {!! $pendingCount !!} {!! $pendingCount === '1' ? 'request' : 'requests' !!}

What they will use it for: {!! $purpose !!}

Review in admin: {!! $adminUrl !!}

