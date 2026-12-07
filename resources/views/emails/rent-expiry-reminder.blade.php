<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengingat Masa Sewa {{ config('kos.name') }}</title>
</head>
<body style="margin:0; padding:0; background-color:#F6F1E8; font-family:'Segoe UI', Arial, sans-serif; color:#1B2233;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F6F1E8; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:580px; background-color:#FFFFFF; border:1px solid #DCD6C9; border-radius:10px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#1F2A44; padding:22px 26px; border-bottom:3px solid #C6A75E;">
                            <p style="margin:0 0 4px; font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:#D8BE7B;">
                                Pengingat Masa Sewa H-{{ $daysLeft }}
                            </p>
                            <h1 style="margin:0; font-family:Georgia, 'Times New Roman', serif; font-size:22px; font-weight:600; color:#FFFFFF;">
                                {{ config('kos.name') }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px;">
                            <p style="margin:0 0 14px; font-size:15px; line-height:1.6; color:#1B2233;">
                                Halo <strong>{{ $tenancy->user?->name ?? 'Penghuni' }}</strong>,
                            </p>
                            <p style="margin:0 0 18px; font-size:15px; line-height:1.6; color:#1B2233;">
                                Kami menginformasikan bahwa masa sewa kamar <strong>{{ $roomCode }}</strong> Anda akan berakhir
                                <strong>{{ $daysLeft === 1 ? 'besok (1 hari lagi)' : $daysLeft.' hari lagi' }}</strong>,
                                tepatnya pada tanggal <strong>{{ $tenancy->end_date->translatedFormat('d F Y') }}</strong>.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F6F1E8; border:1px solid #DCD6C9; border-radius:8px; margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <p style="margin:0 0 8px; font-size:14px; color:#1B2233;">
                                            <strong style="color:#1F2A44;">Kamar &amp; Tipe:</strong>
                                            {{ $roomCode }} ({{ $tenancy->room?->type ?? 'Kamar Sewa' }})
                                        </p>
                                        <p style="margin:0 0 8px; font-size:14px; color:#1B2233;">
                                            <strong style="color:#1F2A44;">Tanggal Berakhir:</strong>
                                            {{ $tenancy->end_date->translatedFormat('d F Y') }}
                                        </p>
                                        <p style="margin:0; font-size:14px; color:#1B2233;">
                                            <strong style="color:#1F2A44;">Tarif Sewa Bulanan:</strong>
                                            Rp {{ number_format((float) $tenancy->monthly_price, 0, ',', '.') }}
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#1B2233;">
                                Bila Anda berencana memperpanjang masa sewa, silakan periksa tagihan pada area penghuni atau konfirmasi kepada pengelola melalui WhatsApp.
                            </p>

                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin-bottom:18px;">
                                <tr>
                                    <td style="border-radius:8px; background-color:#C6A75E;">
                                        <a href="{{ $paymentsUrl }}" style="display:inline-block; padding:12px 20px; font-size:14px; font-weight:600; color:#1B2540; text-decoration:none;">
                                            Buka Tagihan &amp; Area Penghuni
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0; font-size:13.5px; line-height:1.6; color:#565D6D;">
                                Atau hubungi pengelola langsung:
                                <a href="{{ $whatsappUrl }}" style="color:#6F5716; font-weight:600; text-decoration:underline;">
                                    WhatsApp {{ config('kos.whatsapp_display') }}
                                </a>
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
