<?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 use Illuminate\Support\Facades\DB;
 
 return new class extends Migration
 {
     /**
      * Run the migrations.
      */
     public function up(): void
     {
         // 1. Add new columns
         Schema::table('hapus_akun_request', function (Blueprint $table) {
             $table->text('catatan')->nullable()->after('alasan');
             $table->string('nama_pendidik')->nullable()->after('id_pendidik');
             $table->string('email_pendidik')->nullable()->after('nama_pendidik');
             $table->string('nik_pendidik')->nullable()->after('email_pendidik');
         });
 
         // 2. Populate existing records with details from pendidik
         if (DB::getDriverName() === 'sqlite') {
             $requests = DB::table('hapus_akun_request')->get();
             foreach ($requests as $r) {
                 $pendidik = DB::table('pendidik')->where('id_pendidik', $r->id_pendidik)->first();
                 if ($pendidik) {
                     DB::table('hapus_akun_request')->where('id_request', $r->id_request)->update([
                         'nama_pendidik' => $pendidik->nama,
                         'email_pendidik' => $pendidik->email,
                         'nik_pendidik' => $pendidik->nik,
                     ]);
                 }
             }
         } else {
             DB::table('hapus_akun_request')
                 ->join('pendidik', 'hapus_akun_request.id_pendidik', '=', 'pendidik.id_pendidik')
                 ->update([
                     'hapus_akun_request.nama_pendidik' => DB::raw('pendidik.nama'),
                     'hapus_akun_request.email_pendidik' => DB::raw('pendidik.email'),
                     'hapus_akun_request.nik_pendidik' => DB::raw('pendidik.nik'),
                 ]);
         }
 
         // 3. Drop existing foreign key and make id_pendidik nullable, then recreate foreign key
         Schema::table('hapus_akun_request', function (Blueprint $table) {
             $table->dropForeign(['id_pendidik']);
         });
 
         Schema::table('hapus_akun_request', function (Blueprint $table) {
             $table->unsignedBigInteger('id_pendidik')->nullable()->change();
             $table->foreign('id_pendidik')
                 ->references('id_pendidik')
                 ->on('pendidik')
                 ->onDelete('set null');
         });
     }
 
     /**
      * Reverse the migrations.
      */
     public function down(): void
     {
         Schema::table('hapus_akun_request', function (Blueprint $table) {
             $table->dropForeign(['id_pendidik']);
         });
 
         Schema::table('hapus_akun_request', function (Blueprint $table) {
             $table->unsignedBigInteger('id_pendidik')->nullable(false)->change();
             $table->foreign('id_pendidik')
                 ->references('id_pendidik')
                 ->on('pendidik')
                 ->onDelete('cascade');
             
             $table->dropColumn(['catatan', 'nama_pendidik', 'email_pendidik', 'nik_pendidik']);
         });
     }
 };
