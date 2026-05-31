<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Reset Password - SIMDIK</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:40px 0;">
    <tr>
      <td align="center">
        <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
          <tr>
            <td style="background:#054a5c;padding:32px 40px;text-align:center;">
              <h1 style="color:#ffffff;margin:0;font-size:22px;font-weight:bold;">SIMDIK</h1>
              <p style="color:#a0ccd8;margin:6px 0 0;font-size:13px;">Reset Password</p>
            </td>
          </tr>
          <tr>
            <td style="padding:36px 40px;">
              <p style="color:#2d3748;font-size:16px;margin:0 0 12px;">Halo, <strong>{{ $user->nama }}</strong>,</p>
              <p style="color:#4a5568;font-size:14px;line-height:1.7;margin:0 0 24px;">
                Kami menerima permintaan untuk mereset password akun SIMDIK Anda.
                Klik tombol di bawah untuk membuat password baru.
              </p>
              <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
                <tr>
                  <td align="center">
                    <a href="{{ $resetUrl }}"
                       style="display:inline-block;background:#054a5c;color:#ffffff;text-decoration:none;padding:14px 32px;border-radius:8px;font-size:15px;font-weight:bold;">
                      Reset Password
                    </a>
                  </td>
                </tr>
              </table>
              <p style="color:#718096;font-size:13px;line-height:1.6;margin:0 0 12px;">
                Link ini hanya berlaku selama <strong>60 menit</strong>.
                Jika Anda tidak meminta reset password, abaikan email ini — akun Anda aman.
              </p>
              <p style="color:#a0aec0;font-size:12px;word-break:break-all;">
                Atau salin link berikut ke browser Anda:<br>
                <a href="{{ $resetUrl }}" style="color:#054a5c;">{{ $resetUrl }}</a>
              </p>
            </td>
          </tr>
          <tr>
            <td style="background:#f7fafc;padding:20px 40px;border-top:1px solid #e2e8f0;text-align:center;">
              <p style="color:#a0aec0;font-size:12px;margin:0;">
                Email otomatis dari sistem SIMDIK. Jangan balas email ini.
              </p>
              <p style="color:#a0aec0;font-size:12px;margin:6px 0 0;">
                © {{ date('Y') }} Yayasan Ihsan Tauhid Bogor
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
