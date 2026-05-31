<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetPassword extends Mailable
{
    use Queueable, SerializesModels;

    public string $resetUrl;

    public function __construct(
        public $user,
        string $token,
        string $role
    ) {
        $frontendUrl    = config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173'));
        $this->resetUrl = "{$frontendUrl}/reset-password?token={$token}&email={$user->email}&role={$role}";
    }

    public function build()
    {
        return $this->subject('Reset Password SIMDIK')
                    ->view('emails.reset_password');
    }
}
