<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notifikasi Green Forum</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f8fafc; padding: 24px; color: #0f172a;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 28px;">
        <div style="margin-bottom: 16px;">
            <span style="display: inline-block; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 5px 14px; border-radius: 9999px;">
                Green Forum · Institut Hijau Indonesia
            </span>
        </div>

        <h2 style="font-size: 18px; font-weight: 800; margin: 0 0 8px;">Halo, {{ $recipientName }}!</h2>
        <p style="font-size: 14px; line-height: 1.6; color: #334155; margin: 0 0 20px;">
            <strong>{{ $actorName }}</strong> {{ $messageText }}.
        </p>

        <div style="text-align: center; margin: 24px 0;">
            <a href="{{ $targetUrl }}" style="display: inline-block; background: #059669; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 13px; padding: 12px 24px; border-radius: 9999px;">
                Buka di Green Forum
            </a>
        </div>

        <p style="font-size: 11px; color: #94a3b8; border-top: 1px solid #f1f5f9; padding-top: 14px; margin: 0;">
            Email ini dikirim otomatis oleh sistem notifikasi Green Forum Institut Hijau Indonesia.
        </p>
    </div>
</body>
</html>
