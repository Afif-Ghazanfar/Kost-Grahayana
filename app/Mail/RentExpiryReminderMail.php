<?php

namespace App\Mail;

use App\Models\Tenancy;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RentExpiryReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tenancy $tenancy,
        public int $daysLeft
    ) {
        $this->tenancy->loadMissing(['user', 'room']);
    }

    public function envelope(): Envelope
    {
        $roomCode = $this->tenancy->room?->code ?? 'Kos';

        $subject = $this->daysLeft === 1
            ? 'Penting: Masa Sewa Kamar '.$roomCode.' Berakhir Besok - '.config('kos.name')
            : 'Pengingat: Masa Sewa Kamar '.$roomCode.' Berakhir '.$this->daysLeft.' Hari Lagi - '.config('kos.name');

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $roomCode = $this->tenancy->room?->code ?? 'Kos';
        $messageText = sprintf(
            'Halo pengelola %s, saya ingin mengonfirmasi perpanjangan sewa kamar %s (berakhir %s).',
            config('kos.name'),
            $roomCode,
            $this->tenancy->end_date->translatedFormat('d F Y')
        );

        return new Content(
            view: 'emails.rent-expiry-reminder',
            with: [
                'tenancy' => $this->tenancy,
                'daysLeft' => $this->daysLeft,
                'roomCode' => $roomCode,
                'paymentsUrl' => route('tenant.payments'),
                'whatsappUrl' => 'https://wa.me/'.config('kos.whatsapp').'?text='.rawurlencode($messageText),
            ],
        );
    }
}
