@php
    use App\Models\PengingatEmail as P;
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $nama = $sewa->customer->nama_customer ?? 'Pelanggan';
    $merk = $sewa->mobil?->merk ?? '-';
    $plat = $sewa->mobil?->no_plat ?? '';
    $tgl = fn ($c) => $c->translatedFormat('l, d F Y · H:i');

    [$label, $judul, $pembuka] = match ($jenis) {
        P::KONFIRMASI => ['BOOKING DIKONFIRMASI', 'Booking Anda sudah kami catat', "Terima kasih, {$nama}. Mobil sudah kami siapkan untuk Anda sesuai jadwal di bawah ini."],
        P::AMBIL => ['PENGINGAT PENGAMBILAN', 'Mobil Anda siap diambil', "Halo {$nama}, ini pengingat bahwa jadwal pengambilan mobil Anda sudah dekat."],
        P::KEMBALI => ['PENGINGAT PENGEMBALIAN', 'Waktu sewa hampir habis', "Halo {$nama}, batas pengembalian {$merk} tinggal sebentar lagi. Mohon kembalikan tepat waktu agar tidak dikenai denda."],
        P::TERLAMBAT => ['MELEWATI BATAS WAKTU', 'Mobil belum dikembalikan', "Halo {$nama}, {$merk} sudah melewati batas pengembalian. Denda keterlambatan berjalan sampai mobil dikembalikan."],
        P::NOTA => ['NOTA PEMBAYARAN', 'Terima kasih telah menyewa', "Halo {$nama}, mobil sudah kami terima kembali. Rincian pembayaran ada di bawah, dan nota PDF terlampir."],
    };

    $baris = [
        ['Mobil', $merk.($plat ? ' · '.$plat : '')],
        [$jenis === P::KONFIRMASI || $jenis === P::AMBIL ? 'Diambil' : 'Mulai sewa', $tgl($sewa->mulai())],
        ['Batas kembali', $tgl($sewa->batasKembali())],
    ];
    if ($jenis === P::NOTA && $sewa->tgl_pengembalian) {
        $baris[] = ['Dikembalikan', $sewa->tgl_pengembalian->translatedFormat('l, d F Y').' · '.substr((string) $sewa->jam_pengembalian, 0, 5)];
    }
    $baris[] = ['Durasi', ($sewa->durasi_hari ?? 1).' hari × '.$rp($sewa->harga)];
    if ($sewa->diskon > 0) {
        $baris[] = ['Diskon', '− '.$rp($sewa->diskon).' ('.$sewa->ket_diskon.')'];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#0a0a0a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f5;padding:32px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5e5e5;">
            {{-- Header --}}
            <tr><td style="background:#0a0a0a;padding:24px 32px;">
                <table role="presentation" width="100%"><tr>
                    <td style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:-.2px;">{{ config('app.name') }}</td>
                    <td align="right" style="color:#a3a3a3;font-size:12px;font-family:Menlo,Consolas,monospace;">{{ $sewa->id_sewa }}</td>
                </tr></table>
            </td></tr>

            {{-- Judul --}}
            <tr><td style="padding:32px 32px 8px;">
                <p style="margin:0 0 8px;font-size:11px;font-weight:700;letter-spacing:1.5px;color:{{ $jenis === P::TERLAMBAT ? '#dc2626' : '#737373' }};">{{ $label }}</p>
                <h1 style="margin:0 0 12px;font-size:24px;line-height:1.25;font-weight:700;letter-spacing:-.4px;">{{ $judul }}</h1>
                <p style="margin:0;font-size:15px;line-height:1.6;color:#404040;">{{ $pembuka }}</p>
            </td></tr>

            {{-- Sorotan waktu --}}
            @if (in_array($jenis, [P::KONFIRMASI, P::AMBIL, P::KEMBALI, P::TERLAMBAT], true))
                @php
                    $waktu = in_array($jenis, [P::KONFIRMASI, P::AMBIL], true) ? $sewa->mulai() : $sewa->batasKembali();
                    $teks = match ($jenis) {
                        P::KONFIRMASI, P::AMBIL => 'Jadwal pengambilan',
                        P::KEMBALI => 'Kembalikan sebelum',
                        P::TERLAMBAT => 'Batas kembali (terlewat)',
                    };
                @endphp
                <tr><td style="padding:24px 32px 0;">
                    <table role="presentation" width="100%" style="border:2px {{ $jenis === P::TERLAMBAT ? 'solid #dc2626' : 'solid #0a0a0a' }};border-radius:12px;">
                        <tr><td style="padding:16px 20px;">
                            <p style="margin:0;font-size:12px;color:#737373;">{{ $teks }}</p>
                            <p style="margin:4px 0 0;font-size:20px;font-weight:700;letter-spacing:-.3px;{{ $jenis === P::TERLAMBAT ? 'color:#dc2626;' : '' }}">{{ $tgl($waktu) }}</p>
                        </td></tr>
                    </table>
                </td></tr>
            @endif

            {{-- Detail --}}
            <tr><td style="padding:24px 32px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                    @foreach ($baris as [$k, $v])
                        <tr>
                            <td style="padding:10px 0;border-bottom:1px solid #f0f0f0;color:#737373;">{{ $k }}</td>
                            <td align="right" style="padding:10px 0;border-bottom:1px solid #f0f0f0;font-weight:600;">{{ $v }}</td>
                        </tr>
                    @endforeach

                    @if ($jenis === P::NOTA)
                        <tr><td style="padding:10px 0;color:#737373;">Biaya sewa</td><td align="right" style="padding:10px 0;">{{ $rp($sewa->biayaSewa()) }}</td></tr>
                        <tr><td style="padding:10px 0;color:#737373;">Denda</td><td align="right" style="padding:10px 0;{{ $sewa->denda > 0 ? 'color:#dc2626;' : '' }}">{{ $sewa->denda > 0 ? $rp($sewa->denda) : '—' }}</td></tr>
                        @if ($sewa->biaya_kerusakan > 0)
                            <tr><td style="padding:10px 0;color:#737373;">Biaya kerusakan{{ $sewa->catatan_kembali ? ' ('.$sewa->catatan_kembali.')' : '' }}</td><td align="right" style="padding:10px 0;color:#dc2626;">{{ $rp($sewa->biaya_kerusakan) }}</td></tr>
                        @endif
                    @elseif ($jenis === P::TERLAMBAT && $estimasiDenda)
                        <tr><td style="padding:10px 0;color:#737373;">Biaya sewa</td><td align="right" style="padding:10px 0;">{{ $rp($sewa->biayaSewa()) }}</td></tr>
                        <tr><td style="padding:10px 0;color:#737373;">Perkiraan denda saat ini</td><td align="right" style="padding:10px 0;color:#dc2626;font-weight:600;">{{ $rp($estimasiDenda['denda']) }}</td></tr>
                    @endif
                </table>
            </td></tr>

            {{-- Total --}}
            <tr><td style="padding:16px 32px 0;">
                <table role="presentation" width="100%" style="background:#0a0a0a;border-radius:12px;">
                    <tr>
                        <td style="padding:16px 20px;color:#a3a3a3;font-size:13px;">
                            {{ match ($jenis) { P::NOTA => 'Total dibayar', P::TERLAMBAT => 'Perkiraan total saat ini', default => 'Biaya sewa' } }}
                        </td>
                        <td align="right" style="padding:16px 20px;color:#ffffff;font-size:20px;font-weight:700;">
                            {{ $rp(match ($jenis) {
                                P::NOTA => $sewa->total(),
                                P::TERLAMBAT => $sewa->biayaSewa() + ($estimasiDenda['denda'] ?? 0),
                                default => $sewa->biayaSewa(),
                            }) }}
                        </td>
                    </tr>
                </table>
                @if ($jenis === P::NOTA && ($sewa->bayar > 0 || $sewa->dp > 0))
                    <p style="margin:10px 0 0;font-size:13px;color:#737373;text-align:right;">
                        @if ($sewa->dp > 0)Dibayar di muka {{ $rp($sewa->dp) }}@endif
                        @if ($sewa->bayar > 0){{ $sewa->dp > 0 ? ' · ' : '' }}Dibayar saat kembali {{ $rp($sewa->bayar) }} · Kembalian {{ $rp($sewa->uang_kembali) }}@endif
                    </p>
                @elseif ($jenis !== P::NOTA && $sewa->dp > 0)
                    <p style="margin:10px 0 0;font-size:13px;color:#737373;text-align:right;">
                        @php $sisaEmail = max(0, $sewa->biayaSewa() + ($jenis === P::TERLAMBAT ? ($estimasiDenda['denda'] ?? 0) : 0) - $sewa->dp); @endphp
                        @if ($sewa->lunasDiMuka())
                            Biaya sewa sudah lunas ({{ $rp($sewa->dp) }}){{ $sisaEmail > 0 ? '. Denda '.$rp($sisaEmail).' dibayar saat pengembalian.' : '.' }}
                        @else
                            Sudah dibayar {{ $rp($sewa->dp) }} · Sisa {{ $rp($sisaEmail) }} dibayar saat pengembalian
                        @endif
                    </p>
                @endif
            </td></tr>

            {{-- Catatan --}}
            <tr><td style="padding:24px 32px 32px;">
                @if ($jenis !== P::NOTA)
                    <p style="margin:0;font-size:13px;line-height:1.6;color:#737373;">
                        Keterlambatan lebih dari {{ config('rental.toleransi_menit') }} menit dikenai denda
                        {{ config('rental.denda_per_jam_persen') + 0 }}% harga harian per jam, maksimal 1× harga harian per hari.
                        @if (in_array($jenis, [P::KONFIRMASI, P::AMBIL], true))
                            Saat pengambilan, mohon bawa KTP/SIM asli.
                        @endif
                    </p>
                @else
                    <p style="margin:0;font-size:13px;line-height:1.6;color:#737373;">Sampai jumpa di perjalanan berikutnya!</p>
                @endif
            </td></tr>

            <tr><td style="padding:20px 32px;border-top:1px solid #f0f0f0;font-size:12px;color:#a3a3a3;">
                {{ config('app.name') }}{{ config('rental.kontak') ? ' · '.config('rental.kontak') : '' }}<br>
                Email ini dikirim otomatis terkait transaksi {{ $sewa->id_sewa }}.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
