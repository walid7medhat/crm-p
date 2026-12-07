{{--
    Birthday email (BirthdayCelebrationMail). Brand-aware: name/colours come from config/brands.php.
    Email-safe: every coloured cell has a solid bgcolor + background-color; gradients are only
    an extra background-image layer, so clients that strip gradients (Outlook) stay readable.
--}}
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Happy Birthday, {{ $firstName }}!</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        :root { color-scheme: light; supported-color-schemes: light; }
        @media only screen and (max-width: 480px) {
            .px { padding-left: 24px !important; padding-right: 24px !important; }
            .h1 { font-size: 24px !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: {{ $background }}; -webkit-font-smoothing: antialiased;">
    {{-- Inbox preview text --}}
    <div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">{{ $subtitle }} — have a wonderful day, {{ $firstName }}!</div>

    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" bgcolor="{{ $background }}" style="background-color: {{ $background }};">
        <tr>
            <td style="padding: 40px 16px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" bgcolor="#ffffff" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);">
                    <!-- Header -->
                    <tr>
                        <td class="px" bgcolor="{{ $primary }}" style="padding: 40px 40px 38px 40px; text-align: center; background-color: {{ $primary }}; background-image: linear-gradient(135deg, {{ $primary }} 0%, {{ $primaryInk }} 100%);">
                            <p style="margin: 0 0 20px 0; font-size: 12px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: {{ $accent }};">{{ $companyName }}</p>
                            <div style="font-size: 56px; line-height: 1; margin: 0 0 16px 0;">🎂</div>
                            <h1 class="h1" style="margin: 0; font-size: 28px; line-height: 1.25; font-weight: 700; color: #ffffff; letter-spacing: -0.01em;">Happy Birthday, {{ $firstName }}!</h1>
                            <p style="margin: 10px 0 0 0; font-size: 15px; color: #ffffff; opacity: 0.85;">{{ $subtitle }}</p>
                        </td>
                    </tr>
                    <!-- Accent rule -->
                    <tr>
                        <td height="4" bgcolor="{{ $accent }}" style="height: 4px; line-height: 4px; font-size: 0; background-color: {{ $accent }};">&nbsp;</td>
                    </tr>
                    <!-- Main content -->
                    <tr>
                        <td class="px" style="padding: 36px 40px 12px 40px;">
                            <p style="margin: 0 0 18px 0; font-size: 16px; line-height: 1.65; color: #374151;">Dear {{ $userName }},</p>
                            <p style="margin: 0 0 18px 0; font-size: 16px; line-height: 1.65; color: #374151;">Today is all about you! Everyone at <strong style="color: {{ $primary }};">{{ $companyName }}</strong> is wishing you a birthday full of joy, laughter and everything that makes you happy.</p>
                            <p style="margin: 0 0 26px 0; font-size: 16px; line-height: 1.65; color: #374151;">Thank you for being such a valued part of our team. We hope you celebrate in style and take a moment today just for yourself.</p>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td bgcolor="{{ $primarySoft }}" style="text-align: center; padding: 20px; background-color: {{ $primarySoft }}; border: 1px solid {{ $primaryBorder }}; border-radius: 12px;">
                                        <p style="margin: 0; font-size: 18px; font-weight: 700; color: {{ $primary }};">🥳 Have a wonderful day!</p>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 28px 0 30px 0; font-size: 15px; line-height: 1.6; color: #4b5563;">With warm wishes,<br><strong style="color: #111827;">The {{ $companyName }} team</strong></p>
                        </td>
                    </tr>
                </table>
                <!-- Footer -->
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width: 600px; margin: 24px auto 0 auto;">
                    <tr>
                        <td style="text-align: center; padding: 0 20px;">
                            <p style="margin: 0; font-size: 12px; color: #9ca3af;">&copy; {{ date('Y') }} {{ $companyName }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
