<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('subject', 'TeamBoard Notification')</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="max-width:600px; width:100%; background-color:#ffffff; border-radius:14px; border:1px solid #e2e8f0; overflow:hidden;">
                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#312e81; padding:24px 32px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="width:42px; vertical-align:middle;">
                                        <div style="width:36px; height:36px; border-radius:9px; background-color:#4f46e5; color:#ffffff; font-weight:700; font-size:14px; line-height:36px; text-align:center;">
                                            TB
                                        </div>
                                    </td>
                                    <td style="padding-left:12px; vertical-align:middle;">
                                        <div style="font-size:17px; font-weight:700; color:#ffffff; line-height:1.2;">TeamBoard</div>
                                        <div style="font-size:12px; color:#c7d2fe;">Internal Intranet &amp; Announcement System</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:32px;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center;">
                            <p style="margin:0; font-size:12px; color:#64748b; line-height:1.5;">
                                You are receiving this message from <strong>{{ config('app.name', 'TeamBoard') }}</strong>.<br>
                                Please do not reply directly to this automated intranet notification.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

