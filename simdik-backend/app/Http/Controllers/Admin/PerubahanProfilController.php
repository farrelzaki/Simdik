<?php

namespace App\Http\Controllers\Admin;

use App\Services\NotificationService;
use App\Http\Controllers\Controller;
use App\Models\PerubahanProfil;
use App\Models\Pendidik;
use App\Models\Dokumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PerubahanProfilController extends Controller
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
        return Storage::disk('public')->url($fotoPath);
    }

    // List semua request perubahan
    public function index(Request $request)
    {
        $query = PerubahanProfil::with(['pendidik', 'tataUsaha'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'pending');
        }

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->tipe);
        }

        $paginated = $query->paginate(15);

        $paginated->getCollection()->transform(function ($item) {
            $arr = $item->toArray();
            $arr['pendidik']['foto_url'] = $this->makeFotoUrl($item->pendidik->foto_profil ?? null);
            return $arr;
        });

        return response()->json($paginated);
    }

    // Detail satu request
    public function show($id)
    {
        $perubahan = PerubahanProfil::with(['pendidik.dokumen', 'tataUsaha'])
            ->findOrFail($id);

        $data = $perubahan->toArray();

        // Sertakan URL foto profil saat ini milik pendidik
        $data['pendidik']['foto_url'] = $this->makeFotoUrl($perubahan->pendidik->foto_profil);

        return response()->json(['data' => $data]);
    }

    // Setujui atau tolak perubahan
    public function review(Request $request, $id)
    {
        $request->validate([
            'status'  => 'required|in:disetujui,ditolak',
            'catatan' => 'nullable|string',
        ]);

        $perubahan = PerubahanProfil::with('pendidik')->findOrFail($id);

        if ($perubahan->status !== 'pending') {
            return response()->json(['message' => 'Request ini sudah diproses'], 422);
        }

        DB::transaction(function () use ($request, $perubahan) {
            $perubahan->update([
                'status'         => $request->status,
                'catatan'        => $request->catatan,
                'id_tata_usaha'  => $request->user()->id_tata_usaha,
                'tanggal_review' => now(),
            ]);

            if ($request->status === 'disetujui') {

                // ─── PROFIL ───────────────────────────────────────────────────
                if ($perubahan->tipe === 'profil') {
                    $updateData = $perubahan->data_baru ?? [];

                    // Terapkan perubahan field teks (hanya field yang ada di fillable)
                    $allowedFields = [
                        'nama', 'no_hp', 'alamat', 'pendidikan_terakhir',
                        'jabatan', 'unit_kerja', 'tempat_lahir', 'tanggal_lahir',
                        'jenis_kelamin', 'bidang_ajar',
                    ];
                    $fieldUpdate = array_intersect_key(
                        $updateData,
                        array_flip($allowedFields)
                    );

                    // Terapkan foto profil jika ada
                    if ($perubahan->foto_profil_baru) {
                        $oldFoto     = $perubahan->pendidik->foto_profil;
                        $sourcePath  = $perubahan->foto_profil_baru;

                        // Path permanen: ganti prefix folder sementara
                        $permanentPath = str_replace(
                            'foto_profil_perubahan/',
                            'foto_profil/',
                            $sourcePath
                        );

                        // Foto sementara & permanen sama-sama di disk public
                        if (Storage::disk('public')->exists($sourcePath)) {
                            Storage::disk('public')->move($sourcePath, $permanentPath);
                        } elseif (!Storage::disk('public')->exists($permanentPath)) {
                            // File benar-benar hilang — skip update foto
                            Log::warning('Foto profil tidak ditemukan saat approve', [
                                'source'    => $sourcePath,
                                'permanent' => $permanentPath,
                            ]);
                            $permanentPath = null;
                        }

                        // Hapus foto lama (cek dua disk karena data lama mungkin di local)
                        if ($oldFoto) {
                            if (Storage::disk('public')->exists($oldFoto)) {
                                Storage::disk('public')->delete($oldFoto);
                            } elseif (Storage::disk('local')->exists($oldFoto)) {
                                Storage::disk('local')->delete($oldFoto);
                            }
                        }

                        if ($permanentPath) {
                            $fieldUpdate['foto_profil'] = $permanentPath;
                        }
                    }

                    if (!empty($fieldUpdate)) {
                        $perubahan->pendidik->update($fieldUpdate);
                    }

                    NotificationService::pendidik(
                        $perubahan->id_pendidik,
                        'Perubahan Profil Disetujui',
                        'Perubahan data profil Anda telah disetujui dan diterapkan.',
                        'success',
                        '/pendidik/profil'
                    );

                // ─── DOKUMEN ─────────────────────────────────────────────────
                } elseif ($perubahan->tipe === 'dokumen') {
                    $updateData = $perubahan->data_baru;
                    if (is_string($updateData)) {
                        $updateData = json_decode($updateData, true);
                    }

                    $dokumen = Dokumen::firstOrCreate(
                        ['id_pendidik' => $perubahan->id_pendidik],
                        ['status_kelengkapan' => 'tidak_lengkap']
                    );

                    Log::info('Update dokumen disetujui', [
                        'id_perubahan' => $perubahan->id_perubahan,
                        'id_pendidik'  => $perubahan->id_pendidik,
                        'update_data'  => $updateData,
                    ]);

                    $tipe = key($updateData);

                    // Hapus file lama
                    if ($perubahan->data_lama && $oldPath = $perubahan->data_lama[$tipe] ?? null) {
                        Storage::delete($oldPath);
                    }

                    $dataTambahan = $dokumen->data_tambahan ?? [];

                    // Pindah file ke lokasi permanen
                    foreach ($updateData as $field => $path) {
                        if (str_starts_with($path, 'dokumen_perubahan/')) {
                            $newPath = str_replace('dokumen_perubahan/', 'dokumen/', $path);
                            Storage::move($path, $newPath);
                            $updateData[$field] = $newPath;
                        }

                        // Sertifikasi custom → simpan ke data_tambahan
                        if (str_starts_with($field, 'sertifikasi_')) {
                            $dataTambahan[$field] = $updateData[$field];
                            unset($updateData[$field]);
                        }
                    }

                    if (!empty($dataTambahan)) {
                        $updateData['data_tambahan'] = $dataTambahan;
                    }

                    $dokumen->fill($updateData)->save();

                    NotificationService::pendidik(
                        $perubahan->id_pendidik,
                        'Update Dokumen Disetujui',
                        'Dokumen Anda telah berhasil diperbarui.',
                        'success',
                        '/pendidik/dokumen'
                    );
                }

            } else {
                // ─── DITOLAK — hapus file foto sementara jika ada ─────────────
                if ($perubahan->foto_profil_baru && Storage::exists($perubahan->foto_profil_baru)) {
                    Storage::delete($perubahan->foto_profil_baru);
                }

                $jenis = $perubahan->tipe === 'profil' ? 'Perubahan Profil' : 'Update Dokumen';
                NotificationService::pendidik(
                    $perubahan->id_pendidik,
                    "{$jenis} Ditolak",
                    "Request {$jenis} Anda ditolak." . ($request->catatan ? " Catatan: {$request->catatan}" : ''),
                    'error',
                    $perubahan->tipe === 'dokumen' ? '/pendidik/dokumen' : '/pendidik/profil'
                );
            }
        });

        return response()->json(['message' => 'Request berhasil diproses']);
    }
}