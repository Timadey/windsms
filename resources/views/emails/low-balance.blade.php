@extends('emails.layouts.windsms')

@section('title')
Your windsms wallet is running light
@endsection
@section('preheader')
{{ $balance }} left, about {{ $approxMessages }} messages.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;"><tr><td bgcolor="#E7F1FD" style="background:#E7F1FD;border-radius:18px;padding:4px;"><img src="{{ asset('brand/email/kito-running-low.png') }}" width="72" height="81" alt="" style="display:block;width:72px;height:81px;border-radius:14px;"></td></tr></table>
<h1 class="ink h1" style="margin:0 0 14px;font-family:'Bricolage Grotesque','Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:28px;line-height:1.15;font-weight:800;letter-spacing:-0.5px;color:#0B1E3A;">Your wallet is running light</h1>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;">Hi {{ $firstName }}, you have {{ $balance }} left, about {{ $approxMessages }} offer messages. Top up so your next campaign doesn't stall.</p>

@if(!empty($scheduledName))
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 20px;"><tr><td class="mist" bgcolor="#E7F1FD" style="background:#E7F1FD;border-radius:12px;padding:14px 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.5;color:#0B1E3A;"><span class="ink" style="color:#0B1E3A;">{{ $scheduledName }} is scheduled for {{ $scheduledAt }} and needs about {{ $scheduledCost }}.</span></td></tr></table>
@endif

<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;"><tr><td><!--[if mso]><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $topupUrl }}" style="height:50px;v-text-anchor:middle;width:280px;" arcsize="24%" stroke="f" fillcolor="#1B66C9"><w:anchorlock/><center style="color:#FFFFFF;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">Top up</center></v:roundrect><![endif]--><!--[if !mso]><!--><a href="{{ $topupUrl }}" class="btn" style="display:inline-block;background:#1B66C9;color:#FFFFFF;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;font-weight:700;line-height:50px;padding:0 28px;border-radius:12px;text-decoration:none;">Top up</a><!--<![endif]--></td></tr></table>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;margin:8px 0 0;">The windsms team</p>
@endsection

@section('footer')
<p class="slate" style="margin:0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">You're getting this email because you have a windsms account. Questions? Just reply, or write to <a href="mailto:{{ config('mail.reply_to.address') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">{{ config('mail.reply_to.address') }}</a>.<br><a href="{{ url('/terms') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">Terms</a> &nbsp;·&nbsp; <a href="{{ url('/privacy') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">Privacy</a> &nbsp;·&nbsp; <a href="{{ $settingsUrl }}" class="lnk" style="color:#1B66C9;text-decoration:none;">Turn off these reminders</a></p><p class="slate" style="margin:10px 0 0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">© {{ date('Y') }} windsms</p>
@endsection
