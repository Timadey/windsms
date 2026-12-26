@extends('emails.layouts.windsms')

@section('title')
New sign-in to your windsms account
@endsection
@section('preheader')
{{ $device }}, {{ $signedInAt }}.
@endsection

@section('content')
<h1 class="ink h1" style="margin:0 0 14px;font-family:'Bricolage Grotesque','Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:28px;line-height:1.15;font-weight:800;letter-spacing:-0.5px;color:#0B1E3A;">New sign-in to your account</h1>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;">Hi {{ $firstName }}, your windsms account was just signed in to from a device we haven't seen before.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 20px;border-bottom:1px solid #DCE7F5;" class="line"><tr><td class="slate line" style="padding:11px 0;border-top:1px solid #DCE7F5;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.4;color:#4A5D78;" valign="top">When</td><td class="ink line" align="right" style="padding:11px 0 11px 12px;border-top:1px solid #DCE7F5;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.4;font-weight:600;color:#0B1E3A;font-variant-numeric:tabular-nums;" valign="top">{{ $signedInAt }}</td></tr><tr><td class="slate line" style="padding:11px 0;border-top:1px solid #DCE7F5;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.4;color:#4A5D78;" valign="top">Device</td><td class="ink line" align="right" style="padding:11px 0 11px 12px;border-top:1px solid #DCE7F5;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.4;font-weight:600;color:#0B1E3A;font-variant-numeric:tabular-nums;" valign="top">{{ $device }}</td></tr></table>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;">If this was you, there's nothing to do. If not, reset your password now.</p>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;"><tr><td><!--[if mso]><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $forgotUrl }}" style="height:50px;v-text-anchor:middle;width:280px;" arcsize="24%" stroke="f" fillcolor="#1B66C9"><w:anchorlock/><center style="color:#FFFFFF;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">Reset my password</center></v:roundrect><![endif]--><!--[if !mso]><!--><a href="{{ $forgotUrl }}" class="btn" style="display:inline-block;background:#1B66C9;color:#FFFFFF;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;font-weight:700;line-height:50px;padding:0 28px;border-radius:12px;text-decoration:none;">Reset my password</a><!--<![endif]--></td></tr></table>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;margin:8px 0 0;">The windsms team</p>
@endsection

@section('footer')
<p class="slate" style="margin:0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">You're getting this email because you have a windsms account. Questions? Just reply, or write to <a href="mailto:{{ config('mail.reply_to.address') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">{{ config('mail.reply_to.address') }}</a>.<br><a href="{{ url('/terms') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">Terms</a> &nbsp;·&nbsp; <a href="{{ url('/privacy') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">Privacy</a></p><p class="slate" style="margin:10px 0 0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">© {{ date('Y') }} windsms</p>
@endsection
