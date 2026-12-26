<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no, date=no, address=no, email=no">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>@yield('title')</title>
<!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->
<!--[if !mso]><!--><link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&amp;family=Plus+Jakarta+Sans:wght@400;600;700&amp;display=swap" rel="stylesheet"><!--<![endif]-->
<style>
body,table,td,a{-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%}
table,td{mso-table-lspace:0pt;mso-table-rspace:0pt}
img{-ms-interpolation-mode:bicubic;border:0;outline:none;text-decoration:none}
body{margin:0 !important;padding:0 !important;width:100% !important}
a[x-apple-data-detectors]{color:inherit !important;text-decoration:none !important}
@media only screen and (max-width:620px){
 .px{padding-left:20px !important;padding-right:20px !important}
 .h1{font-size:25px !important}
 .outer{padding:12px 8px !important}
}
@media (prefers-color-scheme: dark){
.bg{background:#07162B !important}
.card{background:#0F2647 !important}
.ink{color:#F5F9FF !important}
.slate{color:#B9C7DB !important}
.mist{background:#16365F !important}
.line{border-color:#244A7A !important}
.lnk{color:#7CC4FF !important}
.sg{color:#5FD39A !important}
.sw{color:#FFC861 !important}
.sr{color:#FF9A8C !important}
}
[data-ogsc] .bg{background:#07162B !important}
[data-ogsc] .card{background:#0F2647 !important}
[data-ogsc] .ink{color:#F5F9FF !important}
[data-ogsc] .slate{color:#B9C7DB !important}
[data-ogsc] .mist{background:#16365F !important}
[data-ogsc] .line{border-color:#244A7A !important}
[data-ogsc] .lnk{color:#7CC4FF !important}
[data-ogsc] .sg{color:#5FD39A !important}
[data-ogsc] .sw{color:#FFC861 !important}
[data-ogsc] .sr{color:#FF9A8C !important}
</style>
</head>
<body class="bg" style="margin:0;padding:0;background:#F5F9FF;">
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#F5F9FF;">@yield('preheader')&#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; &#8199;&#65279;&#847; </div>
<table role="presentation" class="bg" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F5F9FF" style="background:#F5F9FF;">
<tr><td align="center" class="outer" style="padding:24px 12px;">
<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">
<tr><td bgcolor="#1B66C9" class="px" style="background:#1B66C9;border-radius:18px 18px 0 0;padding:22px 32px;">
<img src="{{ asset('brand/email/windsms-wordmark-white.png') }}" width="130" height="28" alt="windsms" style="display:block;width:130px;height:28px;font-family:'Bricolage Grotesque','Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:22px;font-weight:800;color:#FFFFFF;">
</td></tr>
<tr><td bgcolor="#FFFFFF" class="card px" style="background:#FFFFFF;border-radius:0 0 18px 18px;padding:32px 32px 30px;">
@yield('content')
</td></tr>
<tr><td class="px" style="padding:22px 32px 8px;">
@yield('footer')
</td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr>
</table>
</body>
</html>
