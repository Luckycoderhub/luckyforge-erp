<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP Demo Verification</title>
</head>
<body style="margin:0; padding:0; background:#f8fafc; font-family:Arial, Helvetica, sans-serif; color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc; padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:620px; background:#ffffff; border:1px solid #e2e8f0; border-radius:18px; overflow:hidden;">
                    <tr>
                        <td style="padding:30px 32px 18px; background:linear-gradient(135deg, #1d4ed8 0%, #4f46e5 100%); color:#ffffff; font-size:28px; font-weight:700; letter-spacing:-0.04em;">
                            Welcome to the ERP demo
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px 8px; font-size:16px; line-height:1.7; color:#111827;">
                            <p style="margin:0 0 12px;">Hello {{ $name }},</p>
                            <p style="margin:0 0 18px;">Thank you for your interest in the ERP demo. Use the one-time verification code below to continue to your secure access page.</p>
                            <div style="margin:18px 0 20px; padding:18px 20px; background:#eef2ff; border:1px solid #c7d2fe; border-radius:12px; text-align:center;">
                                <div style="font-size:12px; font-weight:700; letter-spacing:0.14em; color:#4338ca; text-transform:uppercase; margin-bottom:8px;">Your code</div>
                                <div style="font-size:36px; font-weight:700; letter-spacing:10px; color:#111827;">{{ $otp }}</div>
                            </div>
                            <p style="margin:0 0 12px;">This code expires in 10 minutes. If you did not request demo access, you can ignore this email.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:0 32px 28px; font-size:13px; line-height:1.6; color:#475569;">
                            <p style="margin:0;">We look forward to showing you the ERP operational workflow and manufacturing dashboards.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
