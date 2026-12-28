<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Reset Your Password — RDH Academy') }}</title>
</head>
<body style="margin:0;padding:0;background:#FBF7F0;font-family:Georgia,serif;color:#2B2118;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF7F0;padding:36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width:560px;background:#FFFDF9;border:1px solid #E3D2B4;">
                    <tr>
                        <td style="background:#2B2118;padding:24px;text-align:center;border-bottom:2px solid #A8844A;">
                            <div style="font-size:22px;letter-spacing:0.16em;color:#FBF7F0;font-weight:500;">RDH ACADEMY</div>
                            <div style="font-size:10px;letter-spacing:0.24em;color:#DCC38B;margin-top:4px;font-family:Arial,sans-serif;">ACADEMY OF BEAUTIFICATION</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 28px;font-family:Arial,sans-serif;font-size:14px;line-height:1.7;color:#2B2118;">
                            <h1 style="font-family:Georgia,serif;font-size:24px;font-weight:500;margin:0 0 12px;color:#2B2118;">{{ __('Reset Your Password') }}</h1>
                            <p style="margin:0 0 14px;color:#7B6B58;">{{ __('Hello :name,', ['name' => $user->name]) }}</p>
                            <p style="margin:0 0 22px;color:#7B6B58;">{{ __('We received a request to reset the password for your RDH Academy account. Click the button below to choose a new password:') }}</p>
                            <p style="text-align:center;margin:28px 0;">
                                <a href="{{ $resetUrl }}" style="display:inline-block;padding:13px 28px;background:#A8844A;color:#FFFFFF;text-decoration:none;font-size:12px;letter-spacing:0.16em;text-transform:uppercase;font-weight:600;">
                                    {{ __('Reset Password') }}
                                </a>
                            </p>
                            <p style="margin:0 0 10px;font-size:12px;color:#7B6B58;">{{ __('This link will expire in 60 minutes. If you did not request a password reset, you can safely ignore this email.') }}</p>
                            <p style="margin:0;font-size:11px;color:#A8844A;word-break:break-all;">{{ $resetUrl }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#F0E5D1;padding:14px 24px;text-align:center;font-family:Arial,sans-serif;font-size:11px;color:#7B6B58;border-top:1px solid #E3D2B4;">
                            &copy; {{ date('Y') }} RDH Academy of Beautification. {{ __('All rights reserved.') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
