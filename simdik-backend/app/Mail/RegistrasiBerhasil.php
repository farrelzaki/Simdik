<?php

namespace App\Mail;

use App\Models\Pendidik;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RegistrasiBerhasil extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Pendidik $pendidik
    ) {}

    public function build()
    {
        return $this->subject('Registrasi SIMDIK Berhasil Diterima')
                    ->view('emails.registrasi_berhasil');
    }
}
