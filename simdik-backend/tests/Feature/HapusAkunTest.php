<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Pendidik;
use App\Models\TataUsaha;
use App\Models\HapusAkunRequest;
use Laravel\Sanctum\Sanctum;

class HapusAkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_pendidik_can_request_account_deletion_and_admin_can_process_it()
    {
        // 1. Create a Pendidik
        $pendidik = Pendidik::create([
            'nik' => '9999999999999999',
            'nama' => 'Test Pendidik Hapus',
            'email' => 'test_hapus@example.com',
            'password' => bcrypt('password123'),
            'no_hp' => '08123456789',
            'alamat' => 'Test Address',
            'pendidikan_terakhir' => 'S1',
            'status_kepegawaian' => 'Honorer',
            'status_akun' => 'aktif',
        ]);

        // 2. Create a Tata Usaha (Admin)
        $admin = TataUsaha::create([
            'nama' => 'Test Admin Hapus',
            'email' => 'admin_hapus@example.com',
            'password' => bcrypt('password123'),
        ]);

        // 3. Act as Pendidik using Sanctum
        Sanctum::actingAs($pendidik, ['*']);
        auth('pendidik')->setUser($pendidik);

        // Submit request to delete account
        $response = $this->postJson('/api/pendidik/hapus-akun', [
            'alasan' => 'Ingin berhenti mengajar',
        ]);

        $response->assertStatus(200);

        // Verify request exists in DB with archived fields
        $this->assertDatabaseHas('hapus_akun_request', [
            'id_pendidik' => $pendidik->id_pendidik,
            'nama_pendidik' => 'Test Pendidik Hapus',
            'email_pendidik' => 'test_hapus@example.com',
            'nik_pendidik' => '9999999999999999',
            'alasan' => 'Ingin berhenti mengajar',
            'status' => 'pending',
        ]);

        $requestRow = HapusAkunRequest::where('id_pendidik', $pendidik->id_pendidik)->first();

        // 4. Act as Admin using Sanctum
        Sanctum::actingAs($admin, ['*']);
        auth('tata_usaha')->setUser($admin);

        // Verify admin can fetch requests
        $response = $this->getJson('/api/admin/hapus-akun-request?status=pending');
        $response->assertStatus(200);
        $response->assertJsonFragment(['nama_pendidik' => 'Test Pendidik Hapus']);

        // Reject the request
        $response = $this->patchJson('/api/admin/hapus-akun-request/' . $requestRow->id_request, [
            'status' => 'ditolak',
            'catatan' => 'Berkas Anda belum lengkap',
        ]);

        $response->assertStatus(200);

        // Verify in DB that it is rejected and catatan is saved
        $this->assertDatabaseHas('hapus_akun_request', [
            'id_request' => $requestRow->id_request,
            'status' => 'ditolak',
            'catatan' => 'Berkas Anda belum lengkap',
        ]);

        // Pendidik should still exist
        $this->assertDatabaseHas('pendidik', [
            'id_pendidik' => $pendidik->id_pendidik,
        ]);

        // Change back to pending to test approval (in transaction)
        $requestRow->update(['status' => 'pending']);

        // Approve the request
        $response = $this->patchJson('/api/admin/hapus-akun-request/' . $requestRow->id_request, [
            'status' => 'disetujui',
        ]);

        $response->assertStatus(200);

        // Pendidik should be deleted
        $this->assertDatabaseMissing('pendidik', [
            'id_pendidik' => $pendidik->id_pendidik,
        ]);

        // Request should still exist in DB with status disetujui and archived details preserved (not deleted by cascade)
        $this->assertDatabaseHas('hapus_akun_request', [
            'id_request' => $requestRow->id_request,
            'id_pendidik' => null, // set to null since Pendidik is deleted
            'status' => 'disetujui',
            'nama_pendidik' => 'Test Pendidik Hapus',
            'email_pendidik' => 'test_hapus@example.com',
            'nik_pendidik' => '9999999999999999',
        ]);
    }
}
