<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pendidik;
use App\Models\Dokumen;
use App\Models\Verifikasi;
use App\Models\RiwayatPendidikan;
use App\Mail\AkunDibuatAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class PendidikController extends Controller
{
    private function encodePath(?string $path): ?string
    {
        if (!$path) return null;
        $b64 = base64_encode($path);
        return rtrim(strtr($b64, '+/', '-_'), '=');
    }

    private function makeFotoUrl(?string $fotoPath): ?string
    {
        if (!$fotoPath) return null;
        return \Illuminate\Support\Facades\Storage::disk('public')->url($fotoPath);
    }

    // List semua pendidik aktif
    public function index(Request $request)
    {
        $query = Pendidik::with(['dokumen', 'verifikasi'])
            ->where('status_akun', 'aktif');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama', 'like', "%{$request->search}%")
                  ->orWhere('nik', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('status_kepegawaian')) {
            $query->where('status_kepegawaian', $request->status_kepegawaian);
        }

        if ($request->filled('unit_kerja')) {
            $query->where('unit_kerja', $request->unit_kerja);
        }

        if ($request->filled('pendidikan_terakhir')) {
            $query->where('pendidikan_terakhir', $request->pendidikan_terakhir);
        }

        $paginated = $query->orderBy('nama')->paginate(10);

        $paginated->getCollection()->transform(function ($p) {
            $arr = $p->toArray();
            $arr['foto_url'] = $this->makeFotoUrl($p->foto_profil);
            return $arr;
        });

        return response()->json($paginated);
    }

    // Detail satu pendidik (sertakan riwayat pendidikan)
    public function show($id)
    {
        $pendidik = Pendidik::with(['dokumen', 'verifikasi.tataUsaha', 'riwayatPendidikan'])
            ->findOrFail($id);

        $data = $pendidik->toArray();
        $data['foto_url'] = $this->makeFotoUrl($pendidik->foto_profil);

        // Encode path dokumen agar bisa diakses via /api/file/{path}
        if (isset($data['dokumen'])) {
            $data['dokumen']['data_identitas_url']   = $this->encodePath($data['dokumen']['data_identitas'] ?? null)
                ? '/api/file/' . $this->encodePath($data['dokumen']['data_identitas'])
                : null;
            $data['dokumen']['data_kualifikasi_url'] = $this->encodePath($data['dokumen']['data_kualifikasi'] ?? null)
                ? '/api/file/' . $this->encodePath($data['dokumen']['data_kualifikasi'])
                : null;
            $data['dokumen']['data_sertifikasi_url'] = $this->encodePath($data['dokumen']['data_sertifikasi'] ?? null)
                ? '/api/file/' . $this->encodePath($data['dokumen']['data_sertifikasi'])
                : null;
        }

        return response()->json(['data' => $data]);
    }

    // FIX: Tambah pendidik manual oleh admin — sekarang handle upload berkas + riwayat pendidikan + email
    public function store(Request $request)
    {
        $request->validate([
            'nik'                 => 'required|unique:pendidik,nik',
            'nama'                => 'required|string|max:100',
            'email'               => 'required|email|unique:pendidik,email',
            'password'            => 'required|min:8',
            'no_hp'               => 'nullable|string|max:20',
            'alamat'              => 'nullable|string',
            'pendidikan_terakhir' => 'nullable|string',
            'status_kepegawaian'  => 'required|in:PNS,PPPK,Honorer,GTT',
            'tempat_lahir'        => 'nullable|string',
            'tanggal_lahir'       => 'nullable|date',
            'jenis_kelamin'       => 'nullable|in:Laki-laki,Perempuan',
            'jabatan'             => 'nullable|string',
            'unit_kerja'          => 'nullable|string',
            'bidang_ajar'         => 'nullable|string',
            // Riwayat pendidikan (JSON array)
            'riwayat_pendidikan'       => 'nullable|string',
            // Dokumen (opsional karena admin mungkin tambah manual tanpa berkas)
            'file_identitas'      => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'file_kualifikasi'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'file_sertifikasi'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $passwordPlain = $request->password;

        DB::transaction(function () use ($request, $passwordPlain) {
            $pendidik = Pendidik::create([
                'nik'                 => $request->nik,
                'nama'                => $request->nama,
                'email'               => $request->email,
                'password'            => Hash::make($passwordPlain),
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
                'status_akun'         => 'aktif', // langsung aktif kalau admin yang buat
            ]);

            // FIX: simpan riwayat pendidikan jika diberikan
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

            // FIX: upload berkas jika ada
            $pathIdentitas   = null;
            $pathKualifikasi = null;
            $pathSertifikasi = null;

            if ($request->hasFile('file_identitas')) {
                $pathIdentitas = $request->file('file_identitas')
                    ->store("dokumen/{$pendidik->id_pendidik}", 'local');
            }
            if ($request->hasFile('file_kualifikasi')) {
                $pathKualifikasi = $request->file('file_kualifikasi')
                    ->store("dokumen/{$pendidik->id_pendidik}", 'local');
            }
            if ($request->hasFile('file_sertifikasi')) {
                $pathSertifikasi = $request->file('file_sertifikasi')
                    ->store("dokumen/{$pendidik->id_pendidik}", 'local');
            }

            $kelengkapan = ($pathIdentitas && $pathKualifikasi) ? 'lengkap' : 'tidak_lengkap';

            Dokumen::create([
                'id_pendidik'        => $pendidik->id_pendidik,
                'data_identitas'     => $pathIdentitas,
                'data_kualifikasi'   => $pathKualifikasi,
                'data_sertifikasi'   => $pathSertifikasi,
                'status_kelengkapan' => $kelengkapan,
            ]);

            Verifikasi::create([
                'id_pendidik'        => $pendidik->id_pendidik,
                'id_tata_usaha'      => $request->user()->id_tata_usaha,
                'status_verifikasi'  => 'disetujui',
                'tanggal_verifikasi' => now(),
            ]);

            // FIX: kirim email ke pendidik berisi info akun
            Mail::to($pendidik->email)->send(
                new AkunDibuatAdmin($pendidik, $passwordPlain)
            );
        });

        return response()->json([
            'message' => 'Pendidik berhasil ditambahkan dan email akun telah dikirim',
        ], 201);
    }

    // Edit data pendidik
    public function update(Request $request, $id)
    {
        $pendidik = Pendidik::findOrFail($id);

        $request->validate([
            'nik'                 => 'sometimes|unique:pendidik,nik,' . $id . ',id_pendidik',
            'nama'                => 'sometimes|string|max:100',
            'email'               => 'sometimes|email|unique:pendidik,email,' . $id . ',id_pendidik',
            'no_hp'               => 'sometimes|string|max:20',
            'alamat'              => 'sometimes|string',
            'pendidikan_terakhir' => 'sometimes|string',
            'status_kepegawaian'  => 'sometimes|in:PNS,PPPK,Honorer,GTT',
            'jabatan'             => 'sometimes|string|nullable',
            'unit_kerja'          => 'sometimes|string|nullable',
            'bidang_ajar'         => 'sometimes|string|nullable',
            'tempat_lahir'        => 'sometimes|string|nullable',
            'tanggal_lahir'       => 'sometimes|date|nullable',
            'jenis_kelamin'       => 'sometimes|in:Laki-laki,Perempuan|nullable',
            'password'            => 'sometimes|min:8',
        ]);

        $data = $request->only([
            'nik', 'nama', 'email', 'no_hp', 'alamat',
            'pendidikan_terakhir', 'status_kepegawaian',
            'jabatan', 'unit_kerja', 'bidang_ajar',
            'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin',
        ]);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $pendidik->update($data);

        return response()->json([
            'message' => 'Data pendidik berhasil diperbarui',
            'data'    => $pendidik->fresh()->load(['dokumen', 'verifikasi', 'riwayatPendidikan']),
        ]);
    }

    // Hapus pendidik
    public function destroy($id)
    {
        $pendidik = Pendidik::findOrFail($id);
        $pendidik->delete();

        return response()->json(['message' => 'Data pendidik berhasil dihapus']);
    }
}
