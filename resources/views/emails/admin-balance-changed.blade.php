@extends('emails.layouts.windsms')

@section('title')
{{ $title }}
@endsection
@section('preheader')
{{ $rows['Customer'] }}, by {{ $rows['By'] }}.
@endsection

@section('content')
<h1 class="ink h1" style="margin:0 0 14px;font-family:'Bricolage Grotesque','Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:28px;line-height:1.15;font-weight:800;letter-spacing:-0.5px;color:#0B1E3A;">{{ $title }}</h1>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 20px;border-bottom:1px solid #DCE7F5;" class="line">@foreach ($rows as $name => $value)<tr><td class="slate line" style="padding:11px 0;border-top:1px solid #DCE7F5;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.4;color:#4A5D78;" valign="top">{{ $name }}</td><td class="ink line" align="right" style="padding:11px 0 11px 12px;border-top:1px solid #DCE7F5;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.4;font-weight:600;color:#0B1E3A;font-variant-numeric:tabular-nums;" valign="top">{{ $value }}</td></tr>@endforeach</table>
<p class="ink" style="margin:0 0 16px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;line-height:1.55;color:#0B1E3A;">If you did not expect this, change that admin's password and check the other balance changes.</p>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 24px;"><tr><td><!--[if mso]><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $adminUrl }}" style="height:50px;v-text-anchor:middle;width:280px;" arcsize="24%" stroke="f" fillcolor="#1B66C9"><w:anchorlock/><center style="color:#FFFFFF;font-family:Arial,sans-serif;font-size:16px;font-weight:bold;">See it in admin</center></v:roundrect><![endif]--><!--[if !mso]><!--><a href="{{ $adminUrl }}" class="btn" style="display:inline-block;background:#1B66C9;color:#FFFFFF;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:16px;font-weight:700;line-height:50px;padding:0 28px;border-radius:12px;text-decoration:none;">See it in admin</a><!--<![endif]--></td></tr></table>
@endsection

@section('footer')
<p class="slate" style="margin:0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">Sent to the windsms team by the windsms app.</p><p class="slate" style="margin:10px 0 0;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#4A5D78;">© {{ date('Y') }} windsms</p>
@endsection
