<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi {{ config('kos.name') }}</title>
</head>
<body style="margin:0; padding:0; background-color:#F6F1E8; font-family:'Segoe UI', Arial, sans-serif; color:#1B2233;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F6F1E8; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px; background-color:#FFFFFF; border:1px solid #DCD6C9; border-radius:10px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#1F2A44; padding:22px 26px; border-bottom:3px solid #C6A75E;">
                            <p style="margin:0 0 4px; font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#D8BE7B;">
                                Reset Kata Sandi
                            </p>
                            <h1 style="margin:0; font-family:Georgia, 'Times New Roman', serif; font-size:22px; font-weight:600; color:#FFFFFF;">
                                {{ config('kos.name') }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px;">
                            <p style="margin:0 0 14px; font-size:15px; line-height:1.6; color:#1B2233;">
                                Halo <strong>{{ $user->name }}</strong>,
                            </p>
                            <p style="margin:0 0 18px; font-size:15px; line-height:1.6; color:#1B2233;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda. Masukkan kode OTP 6 angka di bawah ini pada halaman reset kata sandi:
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:20px;">
                                <tr>
                                    <td align="center" style="background-color:#F6F1E8; border:1px solid #C6A75E; border-radius:8px; padding:18px 16px;">
                                        <span style="display:inline-block; font-family:Georgia, 'Times New Roman', serif; font-size:30px; font-weight:700; letter-spacing:0.28em; color:#1F2A44;">
                                            {{ $otpCode }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px; font-size:14px; line-height:1.6; color:#1B2233;">
                                Kode ini berlaku selama <strong>{{ $validMinutes }} menit</strong>. Demi keamanan, jangan bagikan kode ini kepada siapa pun.
                            </p>
                            <p style="margin:0; font-size:13.5px; line-height:1.6; color:#565D6D;">
                                Jika Anda tidak meminta reset kata sandi, abaikan saja email ini dan kata sandi Anda tidak akan berubah.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#F6F1E8; padding:14px 26px; border-top:1px solid #DCD6C9; font-size:12px; color:#565D6D;">
                            Email ini dikirim otomatis oleh sistem {{ config('kos.name') }} ({{ config('kos.address') }}).
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
