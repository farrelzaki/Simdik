<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPendidikan extends Model
{
    protected $primaryKey = 'id_riwayat';
    protected $table      = 'riwayat_pendidikan';

    protected $fillable = [
        'id_pendidik',
        'institusi',
        'jenjang',
        'jurusan',
        'tahun_lulus',
    ];

    protected $casts = [
        'tahun_lulus' => 'integer',
    ];

    public function pendidik()
    {
        return $this->belongsTo(Pendidik::class, 'id_pendidik');
    }
}
