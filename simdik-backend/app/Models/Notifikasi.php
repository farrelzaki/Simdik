<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $primaryKey = 'id_notifikasi';
    protected $table      = 'notifikasi';

    protected $fillable = [
        'id_tata_usaha',
        'id_pendidik',   // FIX: kolom ini ada di migration tapi hilang dari fillable
        'judul',
        'pesan',
        'tipe',
        'link',
        'dibaca',
    ];

    protected $casts = [
        'dibaca' => 'boolean',
    ];

    public function tataUsaha()
    {
        return $this->belongsTo(TataUsaha::class, 'id_tata_usaha');
    }
}
