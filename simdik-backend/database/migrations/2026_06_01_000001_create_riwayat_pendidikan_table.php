<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel baru untuk menyimpan riwayat pendidikan formal pendidik.
     * Sebelumnya data ini diisi di form registrasi tapi tidak pernah disimpan.
     */
    public function up(): void
    {
        if (!Schema::hasTable('riwayat_pendidikan')) {
            Schema::create('riwayat_pendidikan', function (Blueprint $table) {
                $table->id('id_riwayat');
                $table->unsignedBigInteger('id_pendidik');
                $table->string('institusi');
                $table->enum('jenjang', ['SD', 'SMP', 'SMA', 'D3', 'D4', 'S1', 'S2', 'S3']);
                $table->string('jurusan')->nullable();
                $table->year('tahun_lulus')->nullable();
                $table->timestamps();
    
                $table->foreign('id_pendidik')
                      ->references('id_pendidik')
                      ->on('pendidik')
                      ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pendidikan');
    }
};
