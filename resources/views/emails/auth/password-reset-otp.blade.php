<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Kode OTP Reset Kata Sandi — {{ $appName }}</title>
    <style>
        body, table, td, a {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        img {
            border: 0;
            height: auto;
            line-height: 100%;
            outline: none;
            text-decoration: none;
        }
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            background-color: #F8FAFC;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #0F172A;
        }
        @media only screen and (max-width: 600px) {
            .email-wrapper {
                padding: 16px 12px !important;
            }
            .email-container {
                width: 100% !important;
                border-radius: 12px !important;
            }
            .email-header {
                padding: 24px 20px !important;
            }
            .email-body {
                padding: 24px 20px !important;
            }
            .email-footer {
                padding: 20px !important;
            }
            .otp-code {
                font-size: 28px !important;
                letter-spacing: 8px !important;
                padding-left: 8px !important;
            }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0F172A;">
    <!-- Preheader tersembunyi untuk pratinjau inbox tanpa membocorkan kode OTP -->
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:#F8FAFC;">
        Kode verifikasi OTP reset kata sandi akun {{ $appName }} Anda berlaku selama {{ $expiresInMinutes }} menit dan hanya dapat digunakan satu kali.
    </div>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8FAFC;">
        <tr>
            <td align="center" class="email-wrapper" style="padding:36px 16px;">
                <table role="presentation" width="560" cellspacing="0" cellpadding="0" border="0" class="email-container" style="width:100%;max-width:560px;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(15,23,42,0.05);">
                    <!-- Header Brand -->
                    <tr>
                        <td class="email-header" style="background-color:#14532D;padding:28px 32px;text-align:left;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        <span style="display:inline-block;font-size:20px;font-weight:800;letter-spacing:-0.02em;color:#FFFFFF;">
                                            {{ $appName }}
                                        </span>
                                        <span style="display:inline-block;margin-left:8px;padding:3px 10px;border-radius:999px;background-color:rgba(187,247,208,0.16);border:1px solid rgba(187,247,208,0.28);font-size:11px;font-weight:600;color:#DCFCE7;vertical-align:middle;">
                                            Keamanan Akun
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top:8px;font-size:13px;line-height:1.5;color:#BBF7D0;">
                                        Verifikasi Reset Kata Sandi
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td class="email-body" style="padding:32px;">
                            <p style="margin:0 0 12px 0;font-size:16px;font-weight:700;color:#0F172A;">
                                Halo, {{ $userName }}
                            </p>
                            <p style="margin:0 0 24px 0;font-size:14px;line-height:1.65;color:#475569;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun <strong>{{ $appName }}</strong> Anda. Gunakan kode verifikasi OTP 6 digit berikut untuk melanjutkan proses reset kata sandi:
                            </p>

                            <!-- OTP Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px 0;">
                                <tr>
                                    <td align="center" style="background-color:#F0FDF4;border:1.5px solid #16A34A;border-radius:12px;padding:22px 16px;">
                                        <div style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#15803D;margin-bottom:10px;">
                                            Kode Verifikasi OTP
                                        </div>
                                        <div class="otp-code" style="font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace;font-size:34px;font-weight:800;letter-spacing:10px;padding-left:10px;line-height:1.2;color:#14532D;">
                                            {{ $otpCode }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Expiry & Single-Use Info -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px 0;">
                                <tr>
                                    <td style="background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:10px;padding:14px 16px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                <td style="font-size:13px;line-height:1.6;color:#334155;">
                                                    <strong>Masa berlaku:</strong> {{ $expiresInMinutes }} menit (hingga <strong>{{ $expiresAtFormatted }}</strong>)<br>
                                                    <strong>Penggunaan:</strong> Hanya dapat digunakan <strong>satu kali</strong>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Security Warning -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px 0;">
                                <tr>
                                    <td style="background-color:#FFFBEB;border:1px solid #FDE68A;border-left:4px solid #D97706;border-radius:10px;padding:14px 16px;">
                                        <p style="margin:0 0 4px 0;font-size:12px;font-weight:700;color:#92400E;">
                                            Peringatan Keamanan
                                        </p>
                                        <p style="margin:0;font-size:12px;line-height:1.6;color:#78350F;">
                                            Jangan pernah membagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengaku sebagai admin {{ $appName }}. Jika Anda tidak merasa meminta reset kata sandi, Anda dapat mengabaikan email ini dengan aman.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748B;">
                                Permintaan dicatat pada {{ $requestedAtFormatted }}.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td class="email-footer" style="background-color:#F8FAFC;border-top:1px solid #E2E8F0;padding:20px 32px;text-align:center;">
                            <p style="margin:0 0 6px 0;font-size:12px;color:#64748B;">
                                Email ini dikirim otomatis oleh sistem <strong>{{ $appName }}</strong>. Mohon tidak membalas email ini.
                            </p>
                            <p style="margin:0;font-size:11px;color:#94A3B8;">
                                &copy; {{ $year }} {{ $appName }} &middot; Platform Pencarian &amp; Rekomendasi Tim Kompetisi Mahasiswa
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
