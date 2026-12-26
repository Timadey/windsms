@extends('emails.layouts.windsms')

@section('title')
{{ $senderId }} is approved. You can send now
@endsection
@section('preheader')
Your customers will see {{ $senderId }} as the sender.
@endsection

@section('content')
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;"><tr><td bgcolor="#E7F1FD" style="background:#E7F1FD;border-radius:18px;padding:4px;"><img src="{{ asset('brand/email/kito-sent.png') }}" width="72" height="81" alt="" style="display:block;width:72px;height:81px;border-radius:14px;"></td></tr></table>
<h1 class="ink h1" style="margin:0 0 14px;font-family:'Bricolage Grotesque','Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:28px;line-height:1.15;font-weight:800;letter-spacing:-0.5px;color:#0B1E3A;">{{ $senderId }} is approved</h1>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;">Hi {{ $firstName }}, good news. Your sender ID is ready, so your messages can now go out as <strong style="font-weight:700;">{{ $senderId }}</strong>.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 22px;"><tr><td class="mist" bgcolor="#E7F1FD" style="background:#E7F1FD;border-radius:16px;padding:16px;"><span class="slate" style="display:block;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;font-weight:700;color:#4A5D78;margin-bottom:8px;">How it shows on their phone</span><span class="ink" style="display:block;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;font-weight:800;color:#0B1E3A;margin-bottom:8px;">{{ $senderId }}</span><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td class="card" bgcolor="#FFFFFF" style="background:#FFFFFF;border-radius:4px 16px 16px 16px;padding:10px 14px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.45;color:#0B1E3A;"><span class="ink" style="color:#0B1E3A;">Fresh agege bread and meat pies are back! Show this text for 10% off this weekend.</span></td></tr></table></td></tr></table>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;"><tr><td><!--[if mso]><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $newCampaignUrl }}" style="height:50px;v-text-anchor:middle;width:280px;" arcsize="24%" stroke="f" fillcolor="#1B66C9"><w:anchorlock/><center style="color:#FFFFFF;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">Send a campaign</center></v:roundrect><![endif]--><!--[if !mso]><!--><a href="{{ $newCampaignUrl }}" class="btn" style="display:inline-block;background:#1B66C9;color:#FFFFFF;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;font-weight:700;line-height:50px;padding:0 28px;border-radius:12px;text-decoration:none;">Send a campaign</a><!--<![endif]--></td></tr></table>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;margin:8px 0 0;">The windsms team</p>
@endsection

@section('footer')
<p class="slate" style="margin:0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">You're getting this email because you have a windsms account. Questions? Just reply, or write to <a href="mailto:{{ config('mail.reply_to.address') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">{{ config('mail.reply_to.address') }}</a>.<br><a href="{{ url('/terms') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">Terms</a> &nbsp;·&nbsp; <a href="{{ url('/privacy') }}" class="lnk" style="color:#1B66C9;text-decoration:none;">Privacy</a></p><p class="slate" style="margin:10px 0 0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">© {{ date('Y') }} windsms</p>
@endsection
