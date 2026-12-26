{!! $heading !!}
==============================

@foreach ($issues as $issue)
@if (count($issues) > 1)
{!! $issue['title'] !!}
@endif
{!! $issue['detail'] !!}

@endforeach
Open the overview: {!! $adminUrl !!}
