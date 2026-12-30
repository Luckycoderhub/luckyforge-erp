<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New ERP Demo Lead</title>
</head>
<body style="margin:0; padding:0; background:#f3f4f6; font-family:Arial, Helvetica, sans-serif; color:#111827;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6; padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px; background:#ffffff; border:1px solid #e5e7eb; border-radius:18px; overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px 8px; background:linear-gradient(135deg, #0f172a 0%, #312e81 100%); color:#ffffff; font-size:28px; font-weight:700; letter-spacing:-0.04em;">
                            New ERP demo lead
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 32px 4px; font-size:16px; line-height:1.6; color:#111827;">
                            <p style="margin:0 0 16px;">A new person has registered for the ERP demo and is waiting for follow-up.</p>
                            <table cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">
                                <tr>
                                    <td style="padding:12px 14px; font-weight:700; color:#475569; width:120px;">Name</td>
                                    <td style="padding:12px 14px; color:#0f172a;">{{ $lead->name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 14px; font-weight:700; color:#475569; width:120px;">Email</td>
                                    <td style="padding:12px 14px; color:#0f172a;">{{ $lead->email }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:12px 14px; font-weight:700; color:#475569; width:120px;">Phone</td>
                                    <td style="padding:12px 14px; color:#0f172a;">{{ $lead->phone }}</td>
                                </tr>
                                @if (!empty($lead->purpose))
                                    <tr>
                                        <td style="padding:12px 14px; font-weight:700; color:#475569; width:120px; vertical-align:top;">Purpose</td>
                                        <td style="padding:12px 14px; color:#0f172a; line-height:1.5;">{{ $lead->purpose }}</td>
                                    </tr>
                                @endif
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px 28px;">
                            <a href="mailto:{{ $lead->email }}?subject=ERP%20demo%20follow-up" style="display:inline-block; background:#4f46e5; color:#ffffff; text-decoration:none; font-weight:700; padding:12px 18px; border-radius:10px;">Reply to lead</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
