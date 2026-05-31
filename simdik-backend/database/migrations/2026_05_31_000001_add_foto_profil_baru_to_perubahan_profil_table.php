<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perubahan_profil', function (Blueprint $table) {
            $table->string('foto_profil_baru')->nullable()->after('data_baru');
        });
    }

    public function down(): void
    {
        Schema::table('perubahan_profil', function (Blueprint $table) {
            $table->dropColumn('foto_profil_baru');
        });
    }
};
