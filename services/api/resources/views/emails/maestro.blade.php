<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#eef1eb;color:#1c3025;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" style="width:100%;border-collapse:collapse;background:#eef1eb;"><tr><td style="padding:32px 12px;">
<table role="presentation" style="width:100%;max-width:600px;margin:0 auto;border-collapse:collapse;background:#ffffff;">
<tr><td style="background:#082b1c;padding:28px 32px;border-bottom:4px solid #c4a15c;color:#fff;text-align:{{ $locale === 'ar' ? 'right' : 'left' }};"><span style="color:#d9b86f;font-size:12px;letter-spacing:3px;">MAESTRO</span><br><span style="font-family:Georgia,serif;font-size:25px;line-height:1.5;">Rent a Car</span></td></tr>
<tr><td style="padding:34px 32px;font-size:16px;line-height:1.75;color:#20372a;overflow-wrap:anywhere;">{!! $content !!}</td></tr>
<tr><td style="padding:22px 32px;background:#f5f7f2;border-top:1px solid #e4eadf;color:#526755;font-size:13px;line-height:1.7;">{{ $locale === 'ar' ? 'فريق مايسترو لتأجير السيارات' : 'The Maestro Rent a Car team' }}<br><span style="color:#897340;">{{ $locale === 'ar' ? 'دبي وأبوظبي' : 'Dubai & Abu Dhabi' }}</span></td></tr>
</table></td></tr></table></body></html>
