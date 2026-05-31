<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pendidik;
use App\Models\Dokumen;
use App\Models\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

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

        // Inject foto_url ke tiap item
        $paginated->getCollection()->transform(function ($p) {
            $arr = $p->toArray();
            $arr['foto_url'] = $this->makeFotoUrl($p->foto_profil);
            return $arr;
        });

        return response()->json($paginated);
    }

    // Detail satu pendidik
    public function show($id)
    {
        $pendidik = Pendidik::with(['dokumen', 'verifikasi.tataUsaha'])
            ->findOrFail($id);

        $data = $pendidik->toArray();
        $data['foto_url'] = $this->makeFotoUrl($pendidik->foto_profil);
        return response()->json(['data' => $data]);
    }

    // Tambah pendidik manual oleh admin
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
                'status_akun'         => 'aktif', // langsung aktif kalau admin yang buat
            ]);

            Dokumen::create(['id_pendidik' => $pendidik->id_pendidik]);

            Verifikasi::create([
                'id_pendidik'       => $pendidik->id_pendidik,
                'id_tata_usaha'     => $request->user()->id_tata_usaha,
                'status_verifikasi' => 'disetujui',
                'tanggal_verifikasi' => now(),
            ]);
        });

        return response()->json(['message' => 'Pendidik berhasil ditambahkan'], 201);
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
            'data'    => $pendidik->fresh()->load(['dokumen', 'verifikasi']),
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