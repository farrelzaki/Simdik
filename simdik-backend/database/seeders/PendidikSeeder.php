<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Pendidik;
use App\Models\Dokumen;
use App\Models\Verifikasi;
use App\Models\RiwayatPendidikan;

class PendidikSeeder extends Seeder
{
    public function run(): void
    {
        $dummyPendidik = [
            [
                'nik'                 => '3273012345670001',
                'nama'                => 'Rian Hidayat, S.Pd.',
                'email'               => 'rian.hidayat@example.com',
                'password'            => Hash::make('password123'),
                'no_hp'               => '081234567890',
                'alamat'              => 'Jl. Cikutra No. 15, Bandung',
                'pendidikan_terakhir' => 'S1 Pendidikan Teknik Informatika',
                'status_kepegawaian'  => 'Honorer',
                'tempat_lahir'        => 'Bandung',
                'tanggal_lahir'       => '1995-05-12',
                'jenis_kelamin'       => 'Laki-laki',
                'jabatan'             => 'Guru Komputer',
                'unit_kerja'          => 'Unit SMK',
                'bidang_ajar'         => 'Teknologi Informasi dan Komunikasi',
                'status_akun'         => 'pending',
                'riwayat'             => [
                    [
                        'institusi'   => 'Universitas Pendidikan Indonesia',
                        'jenjang'     => 'S1',
                        'jurusan'     => 'Pendidikan Ilmu Komputer',
                        'tahun_lulus' => 2017,
                    ]
                ]
            ],
            [
                'nik'                 => '3273012345670002',
                'nama'                => 'Siti Aminah, M.Pd.',
                'email'               => 'siti.aminah@example.com',
                'password'            => Hash::make('password123'),
                'no_hp'               => '087712345678',
                'alamat'              => 'Jl. Setiabudi No. 120, Bandung',
                'pendidikan_terakhir' => 'S2 Pendidikan Bahasa Inggris',
                'status_kepegawaian'  => 'PPPK',
                'tempat_lahir'        => 'Jakarta',
                'tanggal_lahir'       => '1992-09-24',
                'jenis_kelamin'       => 'Perempuan',
                'jabatan'             => 'Guru Bahasa Inggris',
                'unit_kerja'          => 'Unit SMA',
                'bidang_ajar'         => 'Bahasa Inggris',
                'status_akun'         => 'pending',
                'riwayat'             => [
                    [
                        'institusi'   => 'Universitas Negeri Jakarta',
                        'jenjang'     => 'S1',
                        'jurusan'     => 'Pendidikan Bahasa Inggris',
                        'tahun_lulus' => 2014,
                    ],
                    [
                        'institusi'   => 'Universitas Pendidikan Indonesia',
                        'jenjang'     => 'S2',
                        'jurusan'     => 'Pendidikan Bahasa Inggris',
                        'tahun_lulus' => 2017,
                    ]
                ]
            ]
        ];

        foreach ($dummyPendidik as $data) {
            // Find existing by NIK to prevent duplication
            $pendidik = Pendidik::where('nik', $data['nik'])->first();

            if (!$pendidik) {
                $riwayatData = $data['riwayat'];
                unset($data['riwayat']);

                $pendidik = Pendidik::create($data);

                // Buat Riwayat Pendidikan
                foreach ($riwayatData as $r) {
                    RiwayatPendidikan::create([
                        'id_pendidik' => $pendidik->id_pendidik,
                        'institusi'   => $r['institusi'],
                        'jenjang'     => $r['jenjang'],
                        'jurusan'     => $r['jurusan'],
                        'tahun_lulus' => $r['tahun_lulus'],
                    ]);
                }

                // Buat folder dokumen
                $targetDir = storage_path("app/private/dokumen/{$pendidik->id_pendidik}");
                if (!file_exists($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }

                $pathIdentitas = "dokumen/{$pendidik->id_pendidik}/identitas.pdf";
                $pathKualifikasi = "dokumen/{$pendidik->id_pendidik}/kualifikasi.pdf";

                // Cari dummy file yang ada untuk disalin, atau buat file teks dummy
                $sourcePdf = storage_path('app/private/dokumen/1/LuIA3Ukq808gVsnquylvqCEYPvYRW3VL2pehfOez.pdf');
                if (file_exists($sourcePdf)) {
                    copy($sourcePdf, storage_path('app/private/' . $pathIdentitas));
                    copy($sourcePdf, storage_path('app/private/' . $pathKualifikasi));
                } else {
                    file_put_contents(storage_path('app/private/' . $pathIdentitas), 'Dummy PDF Content');
                    file_put_contents(storage_path('app/private/' . $pathKualifikasi), 'Dummy PDF Content');
                }

                // Buat Dokumen
                Dokumen::create([
                    'id_pendidik'        => $pendidik->id_pendidik,
                    'data_identitas'     => $pathIdentitas,
                    'data_kualifikasi'   => $pathKualifikasi,
                    'status_kelengkapan' => 'lengkap',
                ]);

                // Buat Verifikasi
                Verifikasi::create([
                    'id_pendidik'       => $pendidik->id_pendidik,
                    'status_verifikasi' => 'pending',
                ]);
            }
        }
    }
}
