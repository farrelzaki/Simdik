<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Akun SIMDIK Dibuat - Admin</title>
</head>
<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:40px 0;">
    <tr>
      <td align="center">
        <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
          <tr>
            <td style="background:#054a5c;padding:32px 40px;text-align:center;">
              <h1 style="color:#ffffff;margin:0;font-size:22px;font-weight:bold;">SIMDIK</h1>
              <p style="color:#a0ccd8;margin:6px 0 0;font-size:13px;">Sistem Informasi Manajemen Tenaga Pendidik</p>
            </td>
          </tr>
          <tr>
            <td style="padding:36px 40px;">
              <p style="color:#2d3748;font-size:16px;margin:0 0 12px;">Assalamu'alaikum, <strong>{{ $pendidik->nama }}</strong>,</p>
              <p style="color:#4a5568;font-size:14px;line-height:1.7;margin:0 0 24px;">
                Akun SIMDIK Anda telah dibuat oleh Tim Tata Usaha Yayasan Ihsan Tauhid.
                Berikut adalah informasi login Anda:
              </p>

              <table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f7fa;border-radius:8px;border:1px solid #bee3f8;margin-bottom:24px;">
                <tr>
                  <td style="padding:20px 24px;">
                    <p style="color:#054a5c;font-size:13px;font-weight:bold;margin:0 0 12px;">Kredensial Login</p>
                    <table cellpadding="0" cellspacing="0">
                      <tr>
                        <td style="color:#718096;font-size:13px;padding:4px 0;width:110px;">Email</td>
                        <td style="color:#2d3748;font-size:13px;padding:4px 0;font-weight:bold;">{{ $pendidik->email }}</td>
                      </tr>
                      <tr>
                        <td style="color:#718096;font-size:13px;padding:4px 0;">Password</td>
                        <td style="color:#2d3748;font-size:13px;padding:4px 0;font-weight:bold;font-family:monospace;letter-spacing:1px;">{{ $passwordPlain }}</td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>

              <p style="color:#e53e3e;font-size:13px;background:#fff5f5;border:1px solid #fed7d7;border-radius:6px;padding:12px 16px;margin:0 0 20px;">
                ⚠️ Demi keamanan, segera ganti password Anda setelah login pertama kali.
              </p>

              <p style="color:#4a5568;font-size:14px;line-height:1.7;margin:0;">
                Jika ada pertanyaan atau kendala, silakan hubungi tim administrasi.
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
