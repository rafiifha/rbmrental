{{-- Badge status sewa. Param: $s (Sewa) --}}
@if ($s->isSelesai())
    <span class="badge badge-ok">Selesai</span>
@elseif ($s->isBatal())
    <span class="badge badge-light !text-neutral-400 line-through">Batal</span>
@elseif ($s->isDipesan())
    @if ($s->belumDiambil())
        <span class="badge badge-danger">Belum diambil</span>
    @else
        <span class="badge badge-warn">Booking</span>
    @endif
@elseif ($s->terlambat())
    <span class="badge badge-danger">Terlambat</span>
@else
    <span class="badge badge-info">Berjalan</span>
@endif
