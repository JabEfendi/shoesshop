<?php

/**
 * app/Mail/OrderMail.php
 *
 * Mailable berantrean untuk mengirim notifikasi terkait pesanan (perubahan
 * status, pengiriman, dsb.) dengan subjek, judul, dan isi yang dapat disesuaikan.
 */

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email notifikasi pesanan yang dapat dikustomisasi isinya.
 */
class OrderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Menyiapkan email notifikasi pesanan dengan konten yang dapat diatur.
     *
     * @param  Order  $order  Pesanan yang terkait dengan email.
     * @param  string  $subjectLine  Subjek email.
     * @param  string  $heading  Judul di badan email.
     * @param  string  $messageBody  Isi pesan.
     * @param  string|null  $actionUrl  URL tombol aksi opsional.
     */
    public function __construct(
        public Order $order,
        public string $subjectLine,
        public string $heading,
        public string $messageBody,
        public ?string $actionUrl = null,
    ) {
    }

    /**
     * Menentukan envelope email (subjek).
     *
     * @return Envelope
     */
    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    /**
     * Menentukan konten email (view dan data yang diteruskan ke template).
     *
     * @return Content
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.order',
            with: [
                'order' => $this->order,
                'heading' => $this->heading,
                'messageBody' => $this->messageBody,
                'actionUrl' => $this->actionUrl,
            ],
        );
    }
}
