<?php

namespace App\Mail;

use App\Models\PengingatEmail;
use App\Models\Sewa;
use App\Support\NotaPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Satu mailable untuk semua jenis email sewa (konfirmasi, pengingat, terlambat, nota). */
class SewaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Sewa $sewa, public string $jenis) {}

    public function envelope(): Envelope
    {
        $merk = $this->sewa->mobil?->merk ?? 'mobil';

        $subject = match ($this->jenis) {
            PengingatEmail::KONFIRMASI => "Booking {$this->sewa->id_sewa} dikonfirmasi — {$merk}",
            PengingatEmail::AMBIL => "Pengingat: ambil {$merk} pada ".$this->sewa->mulai()->translatedFormat('l, d M H:i'),
            PengingatEmail::KEMBALI => "Pengingat: kembalikan {$merk} sebelum ".$this->sewa->batasKembali()->translatedFormat('l, d M H:i'),
            PengingatEmail::TERLAMBAT => "{$merk} melewati batas pengembalian",
            PengingatEmail::NOTA => "Nota sewa {$this->sewa->id_sewa} — terima kasih",
        };

        return new Envelope(
            subject: $subject.' · '.config('app.name'),
            bcc: config('rental.email_bcc') ? [new Address(config('rental.email_bcc'))] : [],
        );
    }

    public function content(): Content
    {
        $sewa = $this->sewa;

        return new Content(view: 'emails.sewa', with: [
            'sewa' => $sewa,
            'jenis' => $this->jenis,
            'estimasiDenda' => $this->jenis === PengingatEmail::TERLAMBAT
                ? Sewa::hitungDenda((float) $sewa->harga, $sewa->batasKembali(), now())
                : null,
        ]);
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        if ($this->jenis !== PengingatEmail::NOTA) {
            return [];
        }

        $sewa = $this->sewa;

        return [
            Attachment::fromData(fn () => NotaPdf::buat($sewa), 'Nota_'.$sewa->id_sewa.'.pdf')->withMime('application/pdf'),
        ];
    }
}
