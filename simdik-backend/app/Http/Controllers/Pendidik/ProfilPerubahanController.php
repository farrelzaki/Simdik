<?php

namespace App\Http\Controllers\Pendidik;

use App\Services\NotificationService;
use App\Http\Controllers\Controller;
use App\Models\PerubahanProfil;
use App\Models\Pendidik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilPerubahanController extends Controller
{
    // Lihat semua request perubahan milik pendidik ini
    public function index(Request $request)
    {
        $perubahan = PerubahanProfil::where('id_pendidik', $request->user()->id_pendidik)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json(['data' => $perubahan]);
    }

    // Ajukan perubahan profil (dengan atau tanpa foto)
    public function ajukanPerubahan(Request $request)
    {
        $pendidik = $request->user();

        // Validasi — terima multipart/form-data (ada foto) atau JSON biasa
        $request->validate([
            'foto_profil' => 'sometimes|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        // ─── Parse data_baru & data_lama ────────────────────────────────────
        // Frontend mengirim dua cara:
        //   1. JSON murni: { data_baru: {...}, data_lama: {...} }
        //   2. FormData:   data_baru=JSON_STRING, data_lama=JSON_STRING, foto_profil=FILE
        $dataBaru = [];
        $dataLama = [];

        if ($request->isJson()) {
            // Cara 1 — JSON body
            $dataBaru = $request->input('data_baru', []);
            $dataLama = $request->input('data_lama', []);
        } else {
            // Cara 2 — FormData: data_baru & data_lama dikirim sebagai JSON string
            $dataBaru = json_decode($request->input('data_baru', '{}'), true) ?? [];
            $dataLama = json_decode($request->input('data_lama', '{}'), true) ?? [];
        }

        $adaFoto  = $request->hasFile('foto_profil') && $request->file('foto_profil')->isValid();
        $adaField = !empty($dataBaru);

        if (!$adaField && !$adaFoto) {
            return response()->json(['message' => 'Tidak ada perubahan data'], 422);
        }

        // Cek pending yang sudah ada
        $existing = PerubahanProfil::where('id_pendidik', $pendidik->id_pendidik)
            ->where('tipe', 'profil')
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Masih ada request perubahan yang sedang menunggu verifikasi',
            ], 422);
        }

        // ─── Simpan foto ke storage sementara jika ada ───────────────────────
        $fotoBaru = null;
        if ($adaFoto) {
            $fotoBaru = $request->file('foto_profil')
                ->storeAs(
                    "foto_profil_perubahan/{$pendidik->id_pendidik}",
                    uniqid() . '.' . $request->file('foto_profil')->getClientOriginalExtension(),
                    'r2'
                );
        }

        $perubahan = PerubahanProfil::create([
            'id_pendidik'     => $pendidik->id_pendidik,
            'tipe'            => 'profil',
            'data_lama'       => $dataLama ?: (object)[],  // object kosong jika tidak ada
            'data_baru'       => $dataBaru ?: (object)[],
            'foto_profil_baru' => $fotoBaru,
            'status'          => 'pending',
        ]);

        NotificationService::semuaAdmin(
            "Request Perubahan Profil: {$pendidik->nama}",
            "{$pendidik->nama} mengajukan perubahan data profil." . ($fotoBaru ? ' (termasuk foto profil)' : ''),
            'info',
            '/admin/perubahan-profil'
        );

        return response()->json([
            'message' => 'Request perubahan profil berhasil diajukan, menunggu verifikasi admin',
            'data'    => $perubahan,
        ], 201);
    }

    // Upload foto profil langsung (tanpa verifikasi) — tidak dipakai lagi tapi tetap ada
    public function uploadFoto(Request $request)
    {
        $request->validate([
            'foto' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $pendidik = $request->user();

        if ($pendidik->foto_profil) {
            Storage::disk('r2')->delete($pendidik->foto_profil);
        }

        $path = $request->file('foto')->storeAs(
            "foto_profil/{$pendidik->id_pendidik}",
            uniqid() . '.' . $request->file('foto')->getClientOriginalExtension(),
            'r2'
        );
        $pendidik->update(['foto_profil' => $path]);

        return response()->json([
            'message'  => 'Foto profil berhasil diperbarui',
            'foto_url' => Storage::disk('r2')->url($path),
        ]);
    }

    // Hapus foto profil
    public function hapusFoto(Request $request)
    {
        $pendidik = $request->user();

        if ($pendidik->foto_profil) {
            Storage::disk('r2')->delete($pendidik->foto_profil);
            $pendidik->update(['foto_profil' => null]);
        }

        return response()->json(['message' => 'Foto profil berhasil dihapus']);
    }

    // Ajukan update dokumen
    public function ajukanDokumen(Request $request)
    {
        $request->validate([
            'tipe_dokumen' => ['required', 'string', function ($attribute, $value, $fail) {
                $allowed = ['data_identitas', 'data_kualifikasi', 'data_sertifikasi'];
                if (!in_array($value, $allowed) && !str_starts_with($value, 'sertifikasi_')) {
                    $fail('Tipe dokumen tidak valid.');
                }
            }],
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $pendidik = $request->user();
        $dokumen  = $pendidik->dokumen;
        $tipe     = $request->tipe_dokumen;

        $path = $request->file('file')->storeAs(
            "dokumen_perubahan/{$pendidik->id_pendidik}",
            uniqid() . '.' . $request->file('file')->getClientOriginalExtension(),
            'r2'
        );

        $existingPending = PerubahanProfil::where('id_pendidik', $pendidik->id_pendidik)
            ->where('tipe', 'dokumen')
            ->where('status', 'pending')
            ->whereNotNull('data_baru->' . $tipe)
            ->exists();

        if ($existingPending) {
            return response()->json([
                'message' => 'Masih ada request update dokumen ini yang menunggu verifikasi',
            ], 422);
        }

        $perubahan = PerubahanProfil::create([
            'id_pendidik' => $pendidik->id_pendidik,
            'tipe'        => 'dokumen',
            'data_lama'   => [$tipe => $dokumen?->$tipe],
            'data_baru'   => [$tipe => $path],
            'status'      => 'pending',
        ]);

        NotificationService::semuaAdmin(
            "Request Update Dokumen: {$pendidik->nama}",
            "{$pendidik->nama} mengajukan update dokumen.",
            'info',
            '/admin/perubahan-profil'
        );

        return response()->json([
            'message' => 'Request update dokumen berhasil diajukan, menunggu verifikasi admin',
            'data'    => $perubahan,
        ], 201);
    }
}