<?php

namespace App\Http\Controllers\Pendidik;

use App\Http\Controllers\Controller;
use App\Models\RiwayatPendidikan;
use Illuminate\Http\Request;

class RiwayatPendidikanController extends Controller
{
    // GET /api/pendidik/riwayat-pendidikan
    public function index(Request $request)
    {
        $riwayat = RiwayatPendidikan::where('id_pendidik', $request->user()->id_pendidik)
            ->orderBy('tahun_lulus', 'desc')
            ->get();

        return response()->json(['data' => $riwayat]);
    }

    // POST /api/pendidik/riwayat-pendidikan
    public function store(Request $request)
    {
        $request->validate([
            'institusi'   => 'required|string|max:150',
            'jenjang'     => 'required|in:SD,SMP,SMA,D3,D4,S1,S2,S3',
            'jurusan'     => 'nullable|string|max:100',
            'tahun_lulus' => 'nullable|integer|min:1950|max:' . (date('Y') + 1),
        ]);

        $riwayat = RiwayatPendidikan::create([
            'id_pendidik' => $request->user()->id_pendidik,
            'institusi'   => $request->institusi,
            'jenjang'     => $request->jenjang,
            'jurusan'     => $request->jurusan,
            'tahun_lulus' => $request->tahun_lulus,
        ]);

        return response()->json([
            'message' => 'Riwayat pendidikan berhasil ditambahkan',
            'data'    => $riwayat,
        ], 201);
    }

    // PUT /api/pendidik/riwayat-pendidikan/{id}
    public function update(Request $request, $id)
    {
        $riwayat = RiwayatPendidikan::where('id_riwayat', $id)
            ->where('id_pendidik', $request->user()->id_pendidik)
            ->firstOrFail();

        $request->validate([
            'institusi'   => 'required|string|max:150',
            'jenjang'     => 'required|in:SD,SMP,SMA,D3,D4,S1,S2,S3',
            'jurusan'     => 'nullable|string|max:100',
            'tahun_lulus' => 'nullable|integer|min:1950|max:' . (date('Y') + 1),
        ]);

        $riwayat->update($request->only(['institusi', 'jenjang', 'jurusan', 'tahun_lulus']));

        return response()->json([
            'message' => 'Riwayat pendidikan berhasil diperbarui',
            'data'    => $riwayat,
        ]);
    }

    // DELETE /api/pendidik/riwayat-pendidikan/{id}
    public function destroy(Request $request, $id)
    {
        $riwayat = RiwayatPendidikan::where('id_riwayat', $id)
            ->where('id_pendidik', $request->user()->id_pendidik)
            ->firstOrFail();

        $riwayat->delete();

        return response()->json(['message' => 'Riwayat pendidikan berhasil dihapus']);
    }
}
