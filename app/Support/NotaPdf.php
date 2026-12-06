<?php

namespace App\Support;

use App\Models\Sewa;
use FPDF;

/** Nota transaksi sewa, gaya monokrom (hitam-putih). */
class NotaPdf
{
    public static function buat(Sewa $sewa): string
    {
        $pdf = new FPDF('P', 'mm', 'A5');
        $pdf->SetTitle('Nota '.$sewa->id_sewa);
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 12);
        $pdf->AddPage();
        $w = 124; // lebar area isi (A5 148mm - margin)

        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $jam = fn (?string $t) => $t ? substr($t, 0, 5) : '-';

        // Kepala hitam
        $pdf->SetFillColor(10, 10, 10);
        $pdf->Rect(0, 0, 148, 34, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetXY(12, 10);
        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->Cell($w / 2, 8, 'RENT WHEELS', 0, 0);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell($w / 2, 8, 'NOTA SEWA', 0, 1, 'R');
        $pdf->SetX(12);
        $pdf->SetTextColor(170, 170, 170);
        $pdf->Cell($w / 2, 6, 'Your Journey, Our Priority', 0, 0);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Courier', 'B', 11);
        $pdf->Cell($w / 2, 6, $sewa->id_sewa, 0, 1, 'R');

        $pdf->SetY(44);
        $pdf->SetTextColor(10, 10, 10);

        $label = function (string $t) use ($pdf) {
            $pdf->SetFont('Helvetica', 'B', 7);
            $pdf->SetTextColor(115, 115, 115);
            $pdf->Cell(0, 5, strtoupper($t), 0, 1);
            $pdf->SetTextColor(10, 10, 10);
        };
        $baris = function (string $kiri, string $kanan, bool $tebal = false) use ($pdf, $w) {
            $pdf->SetFont('Helvetica', $tebal ? 'B' : '', 9.5);
            // Nama panjang dipotong agar tidak menimpa kolom kanan.
            // (teks() menghasilkan ISO-8859-1: satu byte per huruf, jadi substr aman.)
            $kiri = self::teks($kiri);
            if ($pdf->GetStringWidth($kiri) > $w * 0.5 - 2) {
                while (strlen($kiri) > 1 && $pdf->GetStringWidth($kiri.'...') > $w * 0.5 - 2) {
                    $kiri = substr($kiri, 0, -1);
                }
                $kiri = rtrim($kiri).'...';
            }
            $pdf->Cell($w * 0.5, 6.5, $kiri, 0, 0);
            $pdf->Cell($w * 0.5, 6.5, self::teks($kanan), 0, 1, 'R');
        };
        $garis = function () use ($pdf, $w) {
            $pdf->SetDrawColor(229, 229, 229);
            $pdf->Line(12, $pdf->GetY() + 2, 12 + $w, $pdf->GetY() + 2);
            $pdf->Ln(6);
        };

        $label('Customer');
        $baris($sewa->customer->nama_customer ?? '-', $sewa->customer->no_telpon ?? '', true);
        $pdf->Ln(2);
        $label('Mobil');
        $baris($sewa->mobil?->merk ?? '-', $sewa->mobil?->no_plat ?? '', true);
        $garis();

        $label('Periode');
        $baris('Mulai sewa', $sewa->mulai()->format('d/m/Y').'  '.$jam($sewa->jam_sewa));
        $baris('Batas kembali', $sewa->batasKembali()->format('d/m/Y').'  '.$jam($sewa->jam_kembali));
        $baris('Dikembalikan', ($sewa->tgl_pengembalian?->format('d/m/Y') ?? '-').'  '.$jam($sewa->jam_pengembalian));
        $garis();

        $label('Rincian biaya');
        $durasi = $sewa->durasi_hari ?? 1;
        if ($sewa->diskon > 0) {
            $baris('Sewa '.$durasi.' hari x '.$rp($sewa->harga), $rp($sewa->biayaSewa() + $sewa->diskon));
            $baris('Diskon ('.str_replace('≥', '>=', (string) $sewa->ket_diskon).')', '- '.$rp($sewa->diskon));
        } else {
            $baris('Sewa '.$durasi.' hari x '.$rp($sewa->harga), $rp($sewa->biayaSewa()));
        }
        $baris('Denda keterlambatan', (float) $sewa->denda > 0 ? $rp($sewa->denda) : '-');
        if ($sewa->biaya_kerusakan > 0) {
            $baris('Biaya kerusakan', $rp($sewa->biaya_kerusakan));
            if ($sewa->catatan_kembali) {
                $pdf->SetFont('Helvetica', 'I', 8);
                $pdf->SetTextColor(115, 115, 115);
                $pdf->MultiCell($w, 4.5, self::teks('  '.$sewa->catatan_kembali));
                $pdf->SetTextColor(10, 10, 10);
            }
        }

        // Total dalam blok hitam
        $pdf->Ln(3);
        $pdf->SetFillColor(10, 10, 10);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell($w * 0.5, 11, '  TOTAL', 0, 0, 'L', true);
        $pdf->Cell($w * 0.5, 11, $rp($sewa->total()).'  ', 0, 1, 'R', true);
        $pdf->SetTextColor(10, 10, 10);
        $pdf->Ln(2);

        if ((int) $sewa->dp > 0) {
            $baris('Dibayar di muka', $rp($sewa->dp));
            if ($sewa->sisaTagihan() > 0) {
                $baris('Tagihan saat kembali', $rp($sewa->sisaTagihan()), true);
            }
        }
        if ((float) $sewa->bayar > 0) {
            $baris((int) $sewa->dp > 0 ? 'Dibayar saat kembali' : 'Dibayar', $rp($sewa->bayar));
            $baris('Kembalian', $rp($sewa->uang_kembali));
        }

        if ((float) $sewa->denda > 0) {
            $pdf->Ln(3);
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->SetTextColor(115, 115, 115);
            $pdf->MultiCell($w, 4.5, self::teks(sprintf(
                'Denda dikenakan atas keterlambatan pengembalian melewati toleransi %d menit: %s%% harga harian per jam, maksimal 1x harga harian per hari.',
                config('rental.toleransi_menit'), config('rental.denda_per_jam_persen') + 0
            )));
        }

        $pdf->SetY(-22);
        $pdf->SetDrawColor(229, 229, 229);
        $pdf->Line(12, $pdf->GetY(), 12 + $w, $pdf->GetY());
        $pdf->Ln(3);
        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->SetTextColor(115, 115, 115);
        $pdf->Cell($w / 2, 4, 'Terima kasih telah menggunakan Rent Wheels.', 0, 0);
        $pdf->Cell($w / 2, 4, 'Dicetak '.now()->format('d/m/Y H:i'), 0, 1, 'R');

        return $pdf->Output('S');
    }

    /** FPDF hanya mendukung Latin-1. */
    private static function teks(string $s): string
    {
        return mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
    }
}
