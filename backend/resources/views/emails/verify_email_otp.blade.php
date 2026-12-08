<!DOCTYPE html>
<html>
<head>
    <title>Kode Verifikasi Email</title>
</head>
<body style="font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #4CAF50; text-align: center;">Verifikasi Email</h2>
        <p>Halo,</p>
        <p>Terima kasih sudah mendaftar di {{ config('app.name') }}. Masukkan kode berikut untuk mengaktifkan akunmu:</p>
        <div style="text-align: center; margin: 20px 0;">
            <span style="font-size: 24px; font-weight: bold; padding: 10px 20px; background-color: #f4f4f4; border-radius: 4px; letter-spacing: 2px;">
                {{ $otp }}
            </span>
        </div>
        <p>Kode ini berlaku selama 15 menit. Jika kamu tidak mendaftar, abaikan email ini.</p>
        <p>Terima kasih,<br>{{ config('app.name') }} Team</p>
    </div>
</body>
</html>
