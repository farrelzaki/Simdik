<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pendidik;
use App\Models\TataUsaha;
use App\Mail\ResetPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    /**
     * Kirim link reset password ke email.
     * Mendukung kedua role: pendidik dan tata_usaha.
     */
    public function kirimLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'role'  => 'required|in:pendidik,tata_usaha',
        ]);

        // Cari user berdasarkan role
        if ($request->role === 'tata_usaha') {
            $user = TataUsaha::where('email', $request->email)->first();
        } else {
            $user = Pendidik::where('email', $request->email)->first();
        }

        // Selalu kembalikan respons sukses agar tidak bocorkan email mana yang terdaftar
        if (!$user) {
            return response()->json([
                'message' => 'Jika email tersebut terdaftar, link reset password telah dikirim.'
            ]);
        }

        // Buat token unik dan simpan ke tabel password_reset_tokens
        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token'      => Hash::make($token),
                'created_at' => now(),
            ]
        );

        // Kirim email reset password
        Mail::to($user->email)->send(new ResetPassword($user, $token, $request->role));

        return response()->json([
            'message' => 'Jika email tersebut terdaftar, link reset password telah dikirim.'
        ]);
    }

    /**
     * Reset password dengan token yang valid.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'                 => 'required|email',
            'token'                 => 'required|string',
            'password'              => 'required|min:8|confirmed',
            'role'                  => 'required|in:pendidik,tata_usaha',
        ]);

        // Cek token di database
        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return response()->json([
                'message' => 'Token reset password tidak valid atau sudah kadaluarsa.'
            ], 422);
        }

        // Token kadaluarsa setelah 60 menit
        $createdAt = \Carbon\Carbon::parse($record->created_at);
        if ($createdAt->diffInMinutes(now()) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return response()->json([
                'message' => 'Token reset password sudah kadaluarsa. Silakan minta link baru.'
            ], 422);
        }

        // Update password
        if ($request->role === 'tata_usaha') {
            $user = TataUsaha::where('email', $request->email)->first();
        } else {
            $user = Pendidik::where('email', $request->email)->first();
        }

        if (!$user) {
            return response()->json(['message' => 'Pengguna tidak ditemukan.'], 404);
        }

        $user->update(['password' => Hash::make($request->password)]);

        // Hapus token setelah digunakan
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return response()->json([
            'message' => 'Password berhasil direset. Silakan login dengan password baru.'
        ]);
    }
}
