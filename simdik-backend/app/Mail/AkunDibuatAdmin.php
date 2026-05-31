<?php

namespace App\Mail;

use App\Models\Pendidik;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AkunDibuatAdmin extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Pendidik $pendidik,
        public string   $passwordPlain
    ) {}

    public function build()
    {
        return $this->subject('Akun SIMDIK Anda Telah Dibuat')
                    ->view('emails.akun_dibuat_admin');
    }
}
