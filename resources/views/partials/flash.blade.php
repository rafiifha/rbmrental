@php
    // Kumpulkan semua pesan sesi menjadi antrean toast untuk app.js
    $flash = [];
    if (session('toast')) {
        $flash[] = session('toast');
    }
    if (session('success')) {
        $flash[] = ['type' => 'success', 'title' => session('success')];
    }
    if (session('error')) {
        $flash[] = ['type' => 'error', 'title' => session('error'), 'duration' => 7000];
    }
    foreach ($errors->getBags() as $bag) {
        if ($bag->any()) {
            $flash[] = [
                'type' => 'error',
                'title' => $bag->count() > 1 ? 'Ada '.$bag->count().' isian yang perlu diperbaiki' : 'Periksa kembali isian Anda',
                'message' => $bag->first(),
                'duration' => 7000,
            ];
        }
    }
@endphp
<script>window.__flash = @json($flash);</script>
