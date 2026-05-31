<?php
// Jalankan: php fix_foto_migration.php
// Script sekali pakai untuk pindahkan foto dari private ke public disk

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;
use App\Models\Pendidik;
use App\Models\PerubahanProfil;

echo "=== Migrasi foto profil dari private ke public ===\n\n";

// 1. Pindah foto_profil aktif pendidik yang ada di private
$pendidiks = Pendidik::whereNotNull('foto_profil')->get();
foreach ($pendidiks as $p) {
    $path = $p->foto_profil;
    if (Storage::disk('local')->exists($path) && !Storage::disk('public')->exists($path)) {
        $content = Storage::disk('local')->get($path);
        Storage::disk('public')->put($path, $content);
        Storage::disk('local')->delete($path);
        echo "[OK] Pindah foto aktif pendidik {$p->id_pendidik}: {$path}\n";
    } elseif (Storage::disk('public')->exists($path)) {
        echo "[SKIP] Sudah di public: {$path}\n";
    } else {
        echo "[WARN] File tidak ditemukan: {$path}\n";
    }
}

// 2. Pindah foto_profil_baru di perubahan yang pending (belum diproses)
$perubahanPending = PerubahanProfil::whereNotNull('foto_profil_baru')
    ->where('status', 'pending')->get();
foreach ($perubahanPending as $pb) {
    $path = $pb->foto_profil_baru;
    if (Storage::disk('local')->exists($path) && !Storage::disk('public')->exists($path)) {
        $content = Storage::disk('local')->get($path);
        Storage::disk('public')->put($path, $content);
        Storage::disk('local')->delete($path);
        echo "[OK] Pindah foto pending id={$pb->id_perubahan}: {$path}\n";
    }
}

echo "\nSelesai.\n";
