{!! $title !!}
==============================

@foreach ($rows as $name => $value)
{!! $name !!}: {!! $value !!}
@endforeach

If you did not expect this, change that admin's password and check the other balance changes.

See it in admin: {!! $adminUrl !!}
