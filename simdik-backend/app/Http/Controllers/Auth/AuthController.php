<?php

namespace App\Http\Controllers\Auth;

use App\Services\NotificationService;
use App\Http\Controllers\Controller;
use App\Models\Pendidik;
use App\Models\TataUsaha;
use App\Models\Dokumen;
use App\Models\Verifikasi;
use App\Models\RiwayatPendidikan;
use App\Mail\RegistrasiBerhasil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    // ─── Show Login Form ──────────────────────────────────
    public function showLogin()
    {
        return view('auth.login');
    }

    // ─── Login ───────────────────────────────────────────
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
            'role'     => 'required|in:pendidik,tata_usaha',
        ]);

        if ($request->role === 'tata_usaha') {
            $user = TataUsaha::where('email', $request->email)->first();
        } else {
            $user = Pendidik::where('email', $request->email)->first();
        }

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah'
            ], 401);
        }

        // Khusus pendidik, cek status akun
        if ($request->role === 'pendidik') {
            if ($user->status_akun === 'pending') {
                return response()->json([
                    'message' => 'Akun sedang menunggu verifikasi',
                    'status'  => 'pending',
                    'data'    => $user->load(['dokumen', 'verifikasi']),
                ], 403);
            }

            if ($user->status_akun === 'ditolak') {
                return response()->json([
                    'message'  => 'Akun ditolak oleh admin',
                    'status'   => 'ditolak',
                    'catatan'  => $user->verifikasi->catatan_verifikasi ?? null,
                ], 403);
            }
        }

        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        $responseRole = ($request->role === 'tata_usaha') ? 'tata_usaha' : 'pendidik';
        return response()->json([
            'message' => 'Login berhasil',
            'token'   => $token,
            'role'    => $responseRole,
            'user'    => $user,
        ]);
    }

    // ─── Register ─────────────────────────────────────────
    public function register(Request $request)
    {
        $request->validate([
            'nik'                 => 'required|unique:pendidik,nik',
            'nama'                => 'required|string|max:100',
            'email'               => 'required|email|unique:pendidik,email',
            'password'            => 'required|min:8|confirmed',
            'no_hp'               => 'required|string|max:20',
            'alamat'              => 'required|string',
            'pendidikan_terakhir' => 'required|string',
            'status_kepegawaian'  => 'required|in:PNS,PPPK,Honorer,GTT',
            // Field tambahan opsional
            'tempat_lahir'        => 'nullable|string',
            'tanggal_lahir'       => 'nullable|date',
            'jenis_kelamin'       => 'nullable|in:Laki-laki,Perempuan',
            'jabatan'             => 'nullable|string',
            'unit_kerja'          => 'nullable|string',
            'bidang_ajar'         => 'nullable|string',
            // Riwayat pendidikan (JSON array dari frontend)
            'riwayat_pendidikan'       => 'nullable|string',
            // Dokumen
            'file_identitas'      => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'file_kualifikasi'    => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'file_sertifikasi'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        DB::transaction(function () use ($request) {
            $pendidik = Pendidik::create([
                'nik'                 => $request->nik,
                'nama'                => $request->nama,
                'email'               => $request->email,
                'password'            => Hash::make($request->password),
                'no_hp'               => $request->no_hp,
                'alamat'              => $request->alamat,
                'pendidikan_terakhir' => $request->pendidikan_terakhir,
                'status_kepegawaian'  => $request->status_kepegawaian,
                'tempat_lahir'        => $request->tempat_lahir,
                'tanggal_lahir'       => $request->tanggal_lahir,
                'jenis_kelamin'       => $request->jenis_kelamin,
                'jabatan'             => $request->jabatan,
                'unit_kerja'          => $request->unit_kerja,
                'bidang_ajar'         => $request->bidang_ajar,
                'status_akun'         => 'pending',
            ]);

            // FIX: simpan riwayat pendidikan jika ada
            if ($request->filled('riwayat_pendidikan')) {
                $riwayatList = json_decode($request->riwayat_pendidikan, true);
                if (is_array($riwayatList)) {
                    foreach ($riwayatList as $item) {
                        if (!empty($item['institusi']) && !empty($item['jenjang'])) {
                            RiwayatPendidikan::create([
                                'id_pendidik' => $pendidik->id_pendidik,
                                'institusi'   => $item['institusi'],
                                'jenjang'     => $item['jenjang'],
                                'jurusan'     => $item['jurusan'] ?? null,
                                'tahun_lulus' => $item['tahun_lulus'] ?? null,
                            ]);
                        }
                    }
                }
            }

            $pathIdentitas   = $request->file('file_identitas')
                                ->store("dokumen/{$pendidik->id_pendidik}", 'local');
            $pathKualifikasi = $request->file('file_kualifikasi')
                                ->store("dokumen/{$pendidik->id_pendidik}", 'local');
            $pathSertifikasi = null;
            if ($request->hasFile('file_sertifikasi')) {
                $pathSertifikasi = $request->file('file_sertifikasi')
                                    ->store("dokumen/{$pendidik->id_pendidik}", 'local');
            }

            Dokumen::create([
                'id_pendidik'        => $pendidik->id_pendidik,
                'data_identitas'     => $pathIdentitas,
                'data_kualifikasi'   => $pathKualifikasi,
                'data_sertifikasi'   => $pathSertifikasi,
                'status_kelengkapan' => 'lengkap',
            ]);

            Verifikasi::create([
                'id_pendidik'       => $pendidik->id_pendidik,
                'status_verifikasi' => 'pending',
            ]);

            // Notifikasi ke semua admin
            NotificationService::semuaAdmin(
                "Registrasi Baru: {$pendidik->nama}",
                "Ada pendaftar baru yang menunggu verifikasi berkas.",
                'info',
                '/admin/registrasi'
            );

            // FIX: kirim email konfirmasi registrasi ke pendidik
            Mail::to($pendidik->email)->send(new RegistrasiBerhasil($pendidik));
        });

        return response()->json([
            'message' => 'Registrasi berhasil, silakan tunggu verifikasi dari admin',
        ], 201);
    }

    // ─── Logout ───────────────────────────────────────────
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }
}
