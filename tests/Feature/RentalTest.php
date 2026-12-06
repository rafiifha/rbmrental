<?php

namespace Tests\Feature;

use App\Mail\SewaMail;
use App\Models\Customer;
use App\Models\FotoKondisi;
use App\Models\LogAktivitas;
use App\Models\Mobil;
use App\Models\PengingatEmail;
use App\Models\Petugas;
use App\Models\Sewa;
use App\Support\Diskon;
use App\Support\Pengingat;
use App\Support\ProfilCustomer;
use App\Support\Servis;
use App\Support\Statistik;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RentalTest extends TestCase
{
    use RefreshDatabase;

    private Petugas $petugas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->petugas = Petugas::create([
            'id_petugas' => 1, 'nama_petugas' => 'Admin Satu', 'username' => 'admin', 'password' => Hash::make('rahasia123'),
            'peran' => Petugas::ADMIN,
        ]);
    }

    private function mobil(array $attr = []): Mobil
    {
        return Mobil::create([
            'merk' => 'Avanza', 'gambar' => 'x.jpg', 'no_plat' => 'D 1234 AB', 'warna' => 'Hitam',
            'tahun' => 2022, 'harga' => 300000, 'status' => Mobil::TERSEDIA, ...$attr,
        ]);
    }

    private function customer(int $id = 1): Customer
    {
        return Customer::create([
            'id_customer' => $id, 'nama_customer' => 'Budi '.$id, 'gender' => 'Laki-laki',
            'no_telpon' => '0812000000'.$id, 'alamat' => 'Bandung',
        ]);
    }

    /** Default: 2 hari (1 Des 10:00 - 3 Des 10:00). */
    private function sewaPayload(Mobil $m, Customer $c, array $override = []): array
    {
        return [
            'id_mobil' => $m->id_mobil, 'id_customer' => $c->id_customer,
            'tlg_sewa' => '2026-12-01', 'jam_sewa' => '10:00',
            'tgl_kembali' => '2026-12-03', 'jam_kembali' => '10:00',
            'bayar_awal' => 10000000, // biaya sewa dibayar di muka (kembalian dicatat di toast)
            ...$override,
        ];
    }

    private function buatSewa(?Mobil $m = null, ?Customer $c = null, array $override = []): Sewa
    {
        $this->actingAs($this->petugas)
            ->post('/sewa', $this->sewaPayload($m ?? $this->mobil(), $c ?? $this->customer(), $override))
            ->assertSessionHasNoErrors();

        return Sewa::latest('id_sewa')->firstOrFail();
    }

    // ---------------------------------------------------------------- Auth

    public function test_halaman_wajib_login_dan_register_publik_ditutup(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/mobil')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
        $this->get('/login')->assertOk()->assertSee('Selamat datang kembali');
    }

    public function test_login_dengan_password_lama_teks_biasa_lalu_di_hash(): void
    {
        Petugas::create(['id_petugas' => 2, 'nama_petugas' => 'Lama', 'username' => 'lama', 'password' => 'admin123']);

        $this->post('/login', ['username' => 'lama', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/login', ['username' => 'lama', 'password' => 'admin123', 'ingat' => '1'])->assertRedirect('/');
        $this->assertAuthenticated();

        $p = Petugas::find(2);
        $this->assertTrue(Hash::check('admin123', $p->password));
        $this->assertNotEmpty($p->remember_token);
    }

    public function test_kelola_petugas_dan_ganti_password(): void
    {
        $this->actingAs($this->petugas);

        $this->post('/petugas', [
            'nama_petugas' => 'Baru', 'username' => 'baru', 'peran' => 'petugas', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh',
        ])->assertSessionHasNoErrors();
        $baru = Petugas::where('username', 'baru')->firstOrFail();
        $this->assertSame(2, $baru->id_petugas);
        $this->assertTrue(Hash::check('abcdefgh', $baru->password));

        $this->post('/petugas', [
            'nama_petugas' => 'X', 'username' => 'baru', 'peran' => 'raja', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertSessionHasErrorsIn('tambah', ['username', 'peran', 'password']);

        $this->delete('/petugas/1')->assertSessionHas('toast');
        $this->assertNotNull(Petugas::find(1)); // tidak bisa hapus diri sendiri
        $this->delete("/petugas/{$baru->id_petugas}");
        $this->assertNull(Petugas::find($baru->id_petugas));

        $this->put('/akun/password', ['password_lama' => 'salah', 'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru'])
            ->assertSessionHasErrors('password_lama');
        $this->put('/akun/password', ['password_lama' => 'rahasia123', 'password' => 'passwordbaru', 'password_confirmation' => 'passwordbaru'])
            ->assertRedirect('/');
        $this->assertTrue(Hash::check('passwordbaru', $this->petugas->fresh()->password));
    }

    public function test_petugas_biasa_tidak_bisa_akses_menu_admin(): void
    {
        $biasa = Petugas::create(['id_petugas' => 2, 'nama_petugas' => 'Biasa', 'username' => 'biasa', 'password' => Hash::make('rahasia123')]);
        $this->assertFalse($biasa->isAdmin()); // peran default: petugas
        $m = $this->mobil();
        $c = $this->customer();

        $this->actingAs($biasa);
        $this->get('/petugas')->assertRedirect('/')->assertSessionHas('toast');
        $this->post('/petugas', ['nama_petugas' => 'X', 'username' => 'x', 'peran' => 'admin', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh']);
        $this->put('/petugas/1/peran', ['peran' => 'petugas']);
        $this->delete('/petugas/1');
        $this->delete("/mobil/{$m->id_mobil}");
        $this->delete("/customer/{$c->id_customer}");
        $this->post('/petugas/tes-email', ['tujuan' => 'a@b.c'])->assertSessionHas('toast');

        $this->assertNull(Petugas::where('username', 'x')->first());
        $this->assertTrue($this->petugas->fresh()->isAdmin());
        $this->assertNotNull(Mobil::find($m->id_mobil));
        $this->assertNotNull(Customer::find($c->id_customer));

        // Menu admin dan tombol hapus tidak tampil, tapi pekerjaan harian tetap bisa.
        $this->get('/mobil')->assertOk()->assertSee('Avanza')->assertDontSee('value="DELETE"', false);
        $this->get('/customer')->assertOk()->assertSee('Budi 1')->assertDontSee('value="DELETE"', false);
        $this->actingAs($this->petugas)->get('/mobil')->assertSee('value="DELETE"', false); // admin melihat tombol hapus
        $this->actingAs($biasa);
        $this->get('/')->assertOk()->assertDontSee(route('petugas.index'), false);
        $this->get('/sewa/create')->assertOk();
        $this->get('/laporan')->assertOk();
    }

    public function test_ubah_peran_petugas(): void
    {
        $this->actingAs($this->petugas);
        $lain = Petugas::create(['id_petugas' => 2, 'nama_petugas' => 'Lain', 'username' => 'lain', 'password' => Hash::make('rahasia123')]);

        // Satu-satunya admin: tidak bisa menurunkan diri sendiri, dan ditandai di halaman.
        $this->put('/petugas/1/peran', ['peran' => 'petugas'])->assertSessionHas('toast');
        $this->assertTrue($this->petugas->fresh()->isAdmin());
        $this->get('/petugas')->assertOk()->assertSee('Admin terakhir tidak bisa diturunkan');

        $this->put('/petugas/2/peran', ['peran' => 'bos'])->assertSessionHasErrors('peran');
        $this->put('/petugas/2/peran', ['peran' => 'admin'])->assertSessionHasNoErrors();
        $this->assertTrue($lain->fresh()->isAdmin());

        // Dengan dua admin, admin lain boleh menurunkan admin pertama.
        $this->actingAs($lain->fresh())->put('/petugas/1/peran', ['peran' => 'petugas']);
        $this->assertFalse($this->petugas->fresh()->isAdmin());
        $this->get('/petugas')->assertOk();
    }

    public function test_alamat_dan_nama_panjang_bisa_disimpan(): void
    {
        $public = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rental_test_public_'.uniqid();
        $this->app->usePublicPath($public);
        $alamat = str_repeat('Jl. Raya Cibaduyut Gg. Mawar No. 12, ', 6); // > 200 karakter
        $nama = 'Muhammad Raffi Ilham Fadhilah Saputra Wijaya Kusuma';

        $this->actingAs($this->petugas)->post('/customer', [
            'nama_customer' => $nama, 'gender' => 'Laki-laki', 'no_telpon' => '081299990000', 'alamat' => trim($alamat),
            'foto_identitas' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertSessionHasNoErrors();

        $c = Customer::where('no_telpon', '081299990000')->firstOrFail();
        $this->assertSame(trim($alamat), $c->alamat);
        $this->assertSame($nama, $c->nama_customer);

        $this->post('/customer', [
            'nama_customer' => 'X', 'gender' => 'Laki-laki', 'no_telpon' => '081299990001', 'alamat' => str_repeat('a', 256),
        ])->assertSessionHasErrors('alamat');

        File::deleteDirectory($public);
    }

    // ---------------------------------------------------------------- Halaman

    public function test_semua_halaman_bisa_dibuka(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        $aktif = $this->buatSewa($m, $c);
        $selesai = $this->buatSewa($this->mobil(['no_plat' => 'B 1 C']), $this->customer(2));
        $this->post("/sewa/{$selesai->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '10:00']);

        foreach (['/', '/customer', '/customer?search=Budi', '/customer/create', "/customer/{$c->id_customer}/edit",
            '/mobil', '/mobil?status=Disewa', '/mobil/create', "/mobil/{$m->id_mobil}/edit",
            '/sewa', '/sewa?filter=terlambat', '/sewa/create', "/sewa/create?mobil={$m->id_mobil}", "/sewa/{$aktif->id_sewa}/edit",
            "/sewa/{$aktif->id_sewa}/kembali", '/laporan', '/laporan?status=Selesai&dari=2026-01-01&search=Budi',
            '/petugas', '/akun/password'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get("/sewa/{$selesai->id_sewa}/kembali")->assertRedirect('/laporan');
        $this->get("/sewa/{$selesai->id_sewa}/edit")->assertRedirect('/laporan');
    }

    // ---------------------------------------------------------------- Aturan bisnis

    public function test_durasi_dibulatkan_ke_atas_per_24_jam(): void
    {
        $d = fn (string $a, string $b) => Sewa::hitungDurasi(Carbon::parse($a), Carbon::parse($b));

        $this->assertSame(1, $d('2026-12-01 10:00', '2026-12-01 15:00'));
        $this->assertSame(1, $d('2026-12-01 10:00', '2026-12-02 10:00'));
        $this->assertSame(2, $d('2026-12-01 10:00', '2026-12-02 10:01'));
        $this->assertSame(7, $d('2026-12-01 08:00', '2026-12-08 08:00'));
    }

    public function test_hitung_denda_dengan_toleransi_dan_batas_harian(): void
    {
        $batas = Carbon::parse('2026-12-03 10:00');
        $denda = fn (string $kembali) => Sewa::hitungDenda(100000, $batas, Carbon::parse($kembali))['denda'];

        $this->assertEquals(0, $denda('2026-12-03 09:00'));       // lebih awal
        $this->assertEquals(0, $denda('2026-12-03 10:30'));       // dalam toleransi 30 menit
        $this->assertEquals(10000, $denda('2026-12-03 10:31'));   // 1 jam
        $this->assertEquals(50000, $denda('2026-12-03 15:00'));   // 5 jam
        $this->assertEquals(100000, $denda('2026-12-04 09:00'));  // 23 jam -> dibatasi 1x harga
        $this->assertEquals(100000, $denda('2026-12-04 10:00'));  // tepat 1 hari
        $this->assertEquals(220000, $denda('2026-12-05 11:30'));  // 2 hari + 2 jam
    }

    public function test_alur_sewa_dan_pengembalian_terlambat(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        $sewa = $this->buatSewa($m, $c);

        $this->assertSame('SW'.now()->format('ymd').'001', $sewa->id_sewa);
        $this->assertSame(300000, $sewa->harga);
        $this->assertSame(2, $sewa->durasi_hari);
        $this->assertSame(600000, $sewa->subtotal);
        $this->assertFalse($m->fresh()->isTersedia());

        // Mobil & customer yang sama tidak boleh disewa lagi
        $this->post('/sewa', $this->sewaPayload($m, $this->customer(2)))->assertSessionHasErrors('id_mobil');
        $this->post('/sewa', $this->sewaPayload($this->mobil(['no_plat' => 'D 5555 XY']), $c))->assertSessionHasErrors('id_customer');

        // Terlambat 1 hari 2 jam 30 menit => 1x harga + 3 jam x 10%. Biaya sewa sudah lunas di muka, jadi yang ditagih hanya denda.
        $this->assertSame(600000, $sewa->dp);
        $this->post("/sewa/{$sewa->id_sewa}/kembali", [
            'tgl_pengembalian' => '2026-12-04', 'jam_pengembalian' => '12:30', 'bayar' => 400000,
        ])->assertRedirect('/sewa')->assertSessionHasNoErrors()->assertSessionHas('toast.action.url');

        $sewa->refresh();
        $this->assertTrue($sewa->isSelesai());
        $this->assertEquals(390000, $sewa->denda);
        $this->assertEquals(990000, $sewa->total());
        $this->assertEquals(10000, $sewa->uang_kembali);
        $this->assertTrue($m->fresh()->isTersedia());
        $this->assertFalse($c->fresh()->punyaSewaTerbuka());
    }

    public function test_pengembalian_menolak_uang_kurang_waktu_mundur_dan_proses_ganda(): void
    {
        $sewa = $this->buatSewa();

        // Telat 2 jam: denda 60rb, dibayar 1rb ditolak.
        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '12:00', 'bayar' => 1000])
            ->assertSessionHasErrors('bayar');
        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-01', 'jam_pengembalian' => '08:00'])
            ->assertSessionHasErrors('jam_pengembalian');
        $this->assertFalse($sewa->fresh()->isSelesai());

        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '10:20'])
            ->assertSessionHasNoErrors();
        $this->assertEquals(0, $sewa->fresh()->denda);      // masih dalam toleransi
        $this->assertEquals(0, $sewa->fresh()->bayar); // sudah lunas di muka, tidak ada tagihan tambahan

        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-09', 'jam_pengembalian' => '10:00'])
            ->assertSessionHasErrors('tgl_pengembalian');
        $this->assertEquals(0, $sewa->fresh()->denda);
    }

    public function test_sewa_data_lama_tanpa_subtotal_dihitung_1x_harga(): void
    {
        $sewa = $this->buatSewa();
        $sewa->forceFill(['subtotal' => null, 'durasi_hari' => null, 'dp' => 0])->save(); // transaksi lama: dibayar saat kembali

        $this->assertEquals(300000, $sewa->fresh()->biayaSewa());
        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '10:00']);
        $this->assertEquals(300000, $sewa->fresh()->bayar);
    }

    public function test_edit_sewa_ganti_mobil_menghitung_ulang_biaya(): void
    {
        $m1 = $this->mobil();
        $m2 = $this->mobil(['no_plat' => 'B 9 Z', 'harga' => 500000]);
        $c = $this->customer();
        $sewa = $this->buatSewa($m1, $c);

        $this->put("/sewa/{$sewa->id_sewa}", $this->sewaPayload($m2, $c, ['tgl_kembali' => '2026-12-05']))->assertSessionHasNoErrors();

        $sewa->refresh();
        $this->assertSame($m2->id_mobil, $sewa->id_mobil);
        $this->assertSame(500000, $sewa->harga);
        $this->assertSame(4, $sewa->durasi_hari);
        $this->assertSame(2000000, $sewa->subtotal);
        $this->assertTrue($m1->fresh()->isTersedia());
        $this->assertFalse($m2->fresh()->isTersedia());
    }

    public function test_batalkan_sewa_aktif_mengembalikan_status_mobil(): void
    {
        $m = $this->mobil();
        $sewa = $this->buatSewa($m);

        $this->delete("/sewa/{$sewa->id_sewa}")->assertSessionHas('toast');
        $this->assertNull(Sewa::find($sewa->id_sewa));
        $this->assertTrue($m->fresh()->isTersedia());
    }

    public function test_tidak_bisa_hapus_mobil_atau_customer_yang_punya_riwayat(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        $this->buatSewa($m, $c);

        $this->delete("/mobil/{$m->id_mobil}")->assertSessionHas('error');
        $this->delete("/customer/{$c->id_customer}")->assertSessionHas('error');
        $this->assertNotNull($m->fresh());
        $this->assertNotNull($c->fresh());
    }

    public function test_status_mobil_manual_hanya_jika_tidak_ada_sewa_aktif(): void
    {
        $m = $this->mobil(['status' => 'Disewa']);
        $payload = ['merk' => 'Avanza', 'no_plat' => 'D 1234 AB', 'warna' => 'Hitam', 'tahun' => 2022, 'harga' => 300000];

        $this->actingAs($this->petugas)->put("/mobil/{$m->id_mobil}", [...$payload, 'status' => 'Tersedia'])->assertSessionHasNoErrors();
        $this->assertTrue($m->fresh()->isTersedia());

        $this->buatSewa($m);
        $this->put("/mobil/{$m->id_mobil}", [...$payload, 'status' => 'Tersedia']);
        $this->assertFalse($m->fresh()->isTersedia());
    }

    // ---------------------------------------------------------------- Booking & ketersediaan

    /** Payload booking mulai $hariLagi dari sekarang jam 10:00 selama $lama hari. */
    private function bookingPayload(Mobil $m, Customer $c, int $hariLagi = 3, int $lama = 2, string $jam = '10:00'): array
    {
        $mulai = now()->addDays($hariLagi);
        $selesai = $mulai->copy()->addDays($lama);

        return [
            'id_mobil' => $m->id_mobil, 'id_customer' => $c->id_customer, 'mode' => 'booking',
            'tlg_sewa' => $mulai->format('Y-m-d'), 'jam_sewa' => $jam,
            'tgl_kembali' => $selesai->format('Y-m-d'), 'jam_kembali' => $jam,
            'bayar_awal' => 10000000,
        ];
    }

    public function test_booking_tidak_mengubah_status_mobil_dan_mencegah_bentrok(): void
    {
        $m = $this->mobil();
        $c1 = $this->customer(1);
        $c2 = $this->customer(2);
        $this->actingAs($this->petugas);

        // Booking hari+3 s/d hari+5 jam 10:00
        $this->post('/sewa', $this->bookingPayload($m, $c1))->assertRedirect('/sewa?tab=booking')->assertSessionHasNoErrors();
        $booking = Sewa::firstOrFail();
        $this->assertTrue($booking->isDipesan());
        $this->assertTrue($m->fresh()->isTersedia()); // mobil masih di garasi

        // Bentrok langsung
        $this->post('/sewa', $this->bookingPayload($m, $c2, 4, 1))->assertSessionHasErrors('id_mobil');
        // Mulai 30 menit setelah booking selesai -> masih dalam jeda 60 menit
        $this->post('/sewa', $this->bookingPayload($m, $c2, 5, 1, '10:30'))->assertSessionHasErrors('id_mobil');
        // Mulai tepat setelah jeda -> boleh
        $this->post('/sewa', $this->bookingPayload($m, $c2, 5, 1, '11:00'))->assertSessionHasNoErrors();
        // Sebelum booking (hari ini) mobil masih bisa disewa langsung oleh customer lain
        $this->post('/sewa', $this->sewaPayload($m, $this->customer(3), [
            'tlg_sewa' => now()->format('Y-m-d'), 'jam_sewa' => now()->format('H:i'),
            'tgl_kembali' => now()->addDay()->format('Y-m-d'), 'jam_kembali' => now()->format('H:i'),
        ]))->assertSessionHasNoErrors();

        // Customer yang sama tidak boleh punya dua sewa yang bertumpuk
        $this->post('/sewa', $this->bookingPayload($this->mobil(['no_plat' => 'B 2 C']), $c1, 4, 1))->assertSessionHasErrors('id_customer');

        $this->assertSame(1, Sewa::aktif()->count());
        $this->assertSame(2, Sewa::dipesan()->count());
    }

    public function test_mode_sewa_divalidasi(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        $this->actingAs($this->petugas);

        // Sewa langsung tapi jadwal 3 hari lagi -> harus booking
        $p = $this->bookingPayload($m, $c);
        unset($p['mode']);
        $this->post('/sewa', $p)->assertSessionHasErrors('tlg_sewa');

        // Booking tapi waktu mulai sudah lewat
        $this->post('/sewa', [...$this->sewaPayload($m, $c), 'mode' => 'booking'])->assertSessionHasErrors('tlg_sewa');
        $this->assertSame(0, Sewa::count());
    }

    public function test_serahkan_booking_dan_pengembalian(): void
    {
        $m = $this->mobil();
        $this->actingAs($this->petugas)->post('/sewa', $this->bookingPayload($m, $this->customer()));
        $booking = Sewa::firstOrFail();

        $this->get("/sewa/{$booking->id_sewa}/kembali")->assertRedirect('/sewa?tab=booking');

        $this->post("/sewa/{$booking->id_sewa}/serahkan")->assertRedirect('/sewa')->assertSessionHasNoErrors();
        $this->assertTrue($booking->fresh()->isBerjalan());
        $this->assertFalse($m->fresh()->isTersedia());

        $this->post("/sewa/{$booking->id_sewa}/serahkan")->assertSessionHas('toast.type', 'error');
        $this->get("/sewa/{$booking->id_sewa}/kembali")->assertOk();
    }

    public function test_serahkan_ditolak_jika_mobil_masih_dibawa_customer_lain(): void
    {
        $m = $this->mobil();
        // Sewa berjalan yang sudah terlambat (batas 3 Des 10:00) dan mobil belum kembali
        $this->buatSewa($m, $this->customer(1), [
            'tlg_sewa' => now()->subDays(3)->format('Y-m-d'), 'tgl_kembali' => now()->subDay()->format('Y-m-d'),
        ]);

        // Booking mulai besok: mobil masih dianggap terpakai (terlambat) hanya sampai sekarang, jadi besok boleh dibooking...
        $this->post('/sewa', $this->bookingPayload($m, $this->customer(2), 1, 1))->assertSessionHasNoErrors();
        $booking = Sewa::dipesan()->firstOrFail();

        // ...tapi tidak bisa diserahkan selama mobil belum dikembalikan
        $this->post("/sewa/{$booking->id_sewa}/serahkan")->assertSessionHasErrors('serahkan');
        $this->assertTrue($booking->fresh()->isDipesan());
    }

    public function test_sewa_terlambat_memblokir_jadwal_sampai_mobil_kembali(): void
    {
        $m = $this->mobil();
        $this->buatSewa($m, $this->customer(1), [
            'tlg_sewa' => now()->subDays(3)->format('Y-m-d'), 'tgl_kembali' => now()->subDay()->format('Y-m-d'),
        ]);

        // Mulai 30 menit lagi -> mobil terlambat belum kembali (+ jeda), jadi bentrok
        $mulai = now()->addMinutes(30);
        $this->getJson('/sewa/ketersediaan?'.http_build_query([
            'mulai' => $mulai->format('Y-m-d H:i'), 'selesai' => $mulai->copy()->addDay()->format('Y-m-d H:i'),
        ]))->assertOk()->assertJsonPath("mobil.{$m->id_mobil}", fn ($alasan) => str_contains($alasan, 'terlambat'));
    }

    public function test_batal_menyimpan_riwayat_dan_tidak_dihitung_pendapatan(): void
    {
        $m = $this->mobil();
        $sewa = $this->buatSewa($m);

        $this->post("/sewa/{$sewa->id_sewa}/batal")->assertSessionHas('toast.type', 'info');
        $this->assertTrue($sewa->fresh()->isBatal());
        $this->assertTrue($m->fresh()->isTersedia());

        // Mobil langsung bisa disewa lagi pada jadwal yang sama
        $this->buatSewa($m, $this->customer(2));

        $this->get('/laporan?status=Batal')->assertOk()->assertSee($sewa->id_sewa);
        $this->get('/laporan')->assertViewHas('ringkasan', fn ($r) => (int) $r->jumlah === 1 && (float) $r->sewa === 600000.0);
        $this->get("/sewa/{$sewa->id_sewa}/edit")->assertRedirect('/laporan');
    }

    public function test_ketersediaan_menyarankan_jadwal_kosong_terdekat(): void
    {
        $m = $this->mobil();
        $ditahan = $this->mobil(['no_plat' => 'B 7 SRV', 'status' => 'Disewa']);
        $this->actingAs($this->petugas);
        // Booking A: hari+3 10:00 s/d hari+5 10:00, booking B: hari+5 13:00 s/d hari+6 13:00 (celah 3 jam)
        $this->post('/sewa', $this->bookingPayload($m, $this->customer(1), 3, 2))->assertSessionHasNoErrors();
        $this->post('/sewa', $this->bookingPayload($m, $this->customer(2), 5, 1, '13:00'))->assertSessionHasNoErrors();

        // Minta 1 hari mulai hari+4 10:00 -> celah tidak cukup, kosong setelah B + jeda 60 menit.
        $mulai = now()->addDays(4)->setTime(10, 0);
        $res = $this->getJson('/sewa/ketersediaan?'.http_build_query([
            'mulai' => $mulai->format('Y-m-d H:i'), 'selesai' => $mulai->copy()->addDay()->format('Y-m-d H:i'),
        ]))->assertOk();

        $res->assertJsonPath("kosong.{$m->id_mobil}", now()->addDays(6)->format('Y-m-d').' 14:00');
        $res->assertJsonPath("kosong.{$ditahan->id_mobil}", null);

        // Durasi 30 menit muat di celah: A selesai 10:00 + jeda = 11:00, B mulai 13:00 - jeda = 12:00.
        $res = $this->getJson('/sewa/ketersediaan?'.http_build_query([
            'mulai' => $mulai->format('Y-m-d H:i'), 'selesai' => $mulai->copy()->addMinutes(30)->format('Y-m-d H:i'),
        ]));
        $res->assertJsonPath("kosong.{$m->id_mobil}", now()->addDays(5)->format('Y-m-d').' 11:00');
    }

    public function test_profil_customer_dari_riwayat_sewa(): void
    {
        $this->assertSame('Baru', ProfilCustomer::nilai(0, 0, 0, 0, 0)['label']);
        $this->assertSame('Langganan', ProfilCustomer::nilai(6, 0, 0, 0, 0)['label']);
        $this->assertSame('Reguler', ProfilCustomer::nilai(6, 1, 0, 0, 0)['label']);
        $this->assertSame('Langganan', ProfilCustomer::nilai(3, 0, 0, 0, 0)['label']);
        $this->assertSame('Reguler', ProfilCustomer::nilai(2, 0, 0, 0, 0)['label']);
        $this->assertSame('Sering telat', ProfilCustomer::nilai(3, 1, 0, 0, 0)['label']);
        $this->assertSame('Sering batal', ProfilCustomer::nilai(1, 0, 2, 0, 0)['label']);
        $this->assertSame('Belum mengembalikan', ProfilCustomer::nilai(9, 0, 0, 1, 0)['label']);

        $m = $this->mobil();
        $c = $this->customer();
        Sewa::create(['id_sewa' => 'SW1', 'id_customer' => 1, 'id_mobil' => $m->id_mobil, 'harga' => 1, 'tlg_sewa' => '2026-01-01', 'tgl_kembali' => '2026-01-02', 'status' => Sewa::SELESAI, 'denda' => 50000]);
        Sewa::create(['id_sewa' => 'SW2', 'id_customer' => 1, 'id_mobil' => $m->id_mobil, 'harga' => 1, 'tlg_sewa' => '2026-02-01', 'tgl_kembali' => '2026-02-02', 'status' => Sewa::SELESAI]);
        Sewa::create(['id_sewa' => 'SW3', 'id_customer' => 1, 'id_mobil' => $m->id_mobil, 'harga' => 1, 'tlg_sewa' => '2026-03-01', 'tgl_kembali' => '2026-03-02', 'status' => Sewa::BATAL]);

        $p = ProfilCustomer::untuk()[1];
        $this->assertSame([2, 1, 1, 0, 50000, 'Sering telat'], [$p['selesai'], $p['telat'], $p['batal'], $p['menunggak'], $p['denda'], $p['label']]);

        $this->actingAs($this->petugas)->get('/sewa/create')->assertOk()->assertSee('Sering telat');
    }

    public function test_diskon_otomatis_sewa_panjang_dan_langganan(): void
    {
        config(['rental.diskon_durasi' => '7:10,14:15', 'rental.diskon_langganan_persen' => 5, 'rental.diskon_maks_persen' => 20]);

        $this->assertSame(['persen' => 0.0, 'diskon' => 0, 'ket' => null], Diskon::hitung(100000, 6, ProfilCustomer::baru()));
        $this->assertSame(70000, Diskon::hitung(100000, 7, null)['diskon']);
        $this->assertSame(15.0, Diskon::hitung(100000, 20, null)['persen']);
        $langganan = ProfilCustomer::nilai(9, 0, 0, 0, 0);
        $this->assertSame(['persen' => 20.0, 'diskon' => 400000, 'ket' => '15% sewa ≥14 hari + 5% langganan'], Diskon::hitung(100000, 20, $langganan));

        // Disimpan: subtotal bersih, diskon & keterangan tercatat, laporan memakai nilai bersih.
        $m = $this->mobil();
        $sewa = $this->buatSewa($m, null, ['tgl_kembali' => '2026-12-08']); // 7 hari x 300.000
        $this->assertSame([7, 1890000, 210000, '10% sewa ≥7 hari'], [$sewa->durasi_hari, $sewa->subtotal, $sewa->diskon, $sewa->ket_diskon]);
        $this->get('/sewa')->assertSee('diskon −210.000', false);
    }

    public function test_form_sewa_menyarankan_sewa_terakhir_customer(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        Sewa::create(['id_sewa' => 'SW1', 'id_customer' => 1, 'id_mobil' => $m->id_mobil, 'harga' => 1, 'durasi_hari' => 2, 'tlg_sewa' => '2026-01-01', 'tgl_kembali' => '2026-01-03', 'status' => Sewa::SELESAI]);
        Sewa::create(['id_sewa' => 'SW2', 'id_customer' => 1, 'id_mobil' => $m->id_mobil, 'harga' => 1, 'durasi_hari' => 5, 'tlg_sewa' => '2026-03-01', 'tgl_kembali' => '2026-03-06', 'status' => Sewa::BATAL]);

        $this->assertSame([1 => ['mobil' => $m->id_mobil, 'durasi' => 2]], ProfilCustomer::sewaTerakhir());
        $this->actingAs($this->petugas)->get('/sewa/create')->assertOk()->assertSee('Pakai lagi');
    }

    public function test_statistik_dashboard_pemakaian_perkiraan_dan_hari_ini(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00'));
        $laris = $this->mobil();
        $sepi = $this->mobil(['merk' => 'Brio', 'no_plat' => 'D 9 X']);
        $c = $this->customer();
        $buat = fn (string $id, array $a) => Sewa::create(['id_sewa' => $id, 'id_customer' => 1, 'id_mobil' => $laris->id_mobil, 'harga' => 100000, ...$a]);

        // Selesai: 15 hari (25 Nov 12:00 - 10 Des 12:00), seluruhnya di dalam jendela 15 Nov - 15 Des.
        $buat('SW1', ['tlg_sewa' => '2026-11-25', 'jam_sewa' => '12:00', 'tgl_kembali' => '2026-12-10', 'jam_kembali' => '12:00',
            'tgl_pengembalian' => '2026-12-10', 'jam_pengembalian' => '12:00', 'subtotal' => 1500000, 'status' => Sewa::SELESAI]);
        // Berjalan sejak 12 Des 12:00 (3 hari dipakai), kembali 20 Des.
        $buat('SW2', ['tlg_sewa' => '2026-12-12', 'jam_sewa' => '12:00', 'tgl_kembali' => '2026-12-20', 'jam_kembali' => '12:00', 'subtotal' => 800000]);
        // Booking diambil hari ini 08:00 belum diserahkan, kembali 17 Des.
        Sewa::create(['id_sewa' => 'SW3', 'id_customer' => 1, 'id_mobil' => $sepi->id_mobil, 'harga' => 100000, 'subtotal' => 200000,
            'tlg_sewa' => '2026-12-15', 'jam_sewa' => '08:00', 'tgl_kembali' => '2026-12-17', 'jam_kembali' => '08:00', 'status' => Sewa::DIPESAN]);

        $p = collect(Statistik::pemakaianMobil(30))->keyBy(fn ($r) => $r['mobil']->id_mobil);
        $this->assertSame(60.0, $p[$laris->id_mobil]['persen']); // (15 + 3) / 30 hari
        $this->assertSame(1500000, $p[$laris->id_mobil]['pendapatan']);
        $this->assertSame(['persen' => 0.0, 'label' => 'Jarang disewa'], ['persen' => $p[$sepi->id_mobil]['persen'], 'label' => $p[$sepi->id_mobil]['label']]);

        $f = Statistik::perkiraanBulanIni();
        $this->assertSame([1500000.0, 1000000.0, 2500000.0], [$f['masuk'], $f['tertunda'], $f['perkiraan']]);

        $this->assertSame(['ambil' => 1, 'kembali' => 0, 'terlambat' => 0], Statistik::hariIni());
        $this->assertSame(3, collect(Statistik::polaHari())->sum('jumlah'));

        $this->actingAs($this->petugas)->get('/')->assertOk()->assertSee('Pemakaian mobil')->assertSee('Perkiraan akhir bulan');
    }

    public function test_link_whatsapp_pengingat(): void
    {
        $this->assertSame('6281234567890', WhatsApp::nomor('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsApp::nomor('+62 812 3456 7890'));
        $this->assertSame('6281234567890', WhatsApp::nomor('81234567890'));
        $this->assertNull(WhatsApp::nomor('12345'));
        $this->assertNull(WhatsApp::nomor(null));

        $m = $this->mobil();
        $sewa = $this->buatSewa($m, $this->customer(), ['tlg_sewa' => now()->format('Y-m-d'), 'jam_sewa' => now()->format('H:i'),
            'tgl_kembali' => now()->addDay()->format('Y-m-d'), 'jam_kembali' => now()->format('H:i')]);

        $link = WhatsApp::link($sewa);
        $this->assertStringStartsWith('https://wa.me/628120000001?text=', $link);
        $pesan = rawurldecode(substr($link, strpos($link, '=') + 1));
        $this->assertStringContainsString('Halo Budi 1', $pesan);
        $this->assertStringContainsString('batas pengembalian', $pesan);
        $this->assertStringContainsString($sewa->id_sewa, $pesan);

        $this->travel(2)->days();
        $this->assertStringContainsString('Perkiraan denda saat ini', WhatsApp::pesan($sewa->fresh(), PengingatEmail::TERLAMBAT));
        $this->get('/sewa')->assertSee('WA pemberitahuan terlambat');

        // Customer tanpa no. telepon valid -> tidak ada tombol.
        Customer::where('id_customer', 1)->update(['no_telpon' => null]);
        $this->assertNull(WhatsApp::link($sewa->fresh()));
    }

    public function test_jadwal_servis_dari_hari_pakai_dan_bulan(): void
    {
        config(['rental.servis_hari_pakai' => 10, 'rental.servis_bulan' => 6, 'rental.servis_segera_persen' => 80]);
        $this->travelTo(Carbon::parse('2026-12-15 12:00'));
        $m = $this->mobil();
        $baru = $this->mobil(['merk' => 'Brio', 'no_plat' => 'D 9 X']);
        $this->customer();
        $selesai = fn (string $id, string $dari, string $sampai) => Sewa::create([
            'id_sewa' => $id, 'id_customer' => 1, 'id_mobil' => $m->id_mobil, 'harga' => 1,
            'tlg_sewa' => $dari, 'jam_sewa' => '12:00', 'tgl_kembali' => $sampai, 'jam_kembali' => '12:00',
            'tgl_pengembalian' => $sampai, 'jam_pengembalian' => '12:00', 'status' => Sewa::SELESAI,
        ]);

        // 8 hari pakai, belum pernah servis -> 80% = segera
        $selesai('SW1', '2026-11-01', '2026-11-09');
        $this->assertSame(['segera', 80], [Servis::status()[$m->id_mobil]['level'], Servis::status()[$m->id_mobil]['persen']]);
        $this->assertSame('ok', Servis::status()[$baru->id_mobil]['level']);

        // +3 hari -> 110% = jatuh tempo, muncul di filter & dashboard
        $selesai('SW2', '2026-12-01', '2026-12-04');
        $this->assertSame('jatuh_tempo', Servis::status()[$m->id_mobil]['level']);
        $this->actingAs($this->petugas)->get('/mobil?status=servis')->assertSee('D 1234 AB')->assertDontSee('D 9 X')->assertSee('Perlu servis');
        $this->get('/')->assertSee('1 mobil perlu atau segera servis');

        // Catat servis 5 Des -> hanya pemakaian setelahnya dihitung; mobil yang ditahan dibuka lagi.
        $m->update(['status' => Mobil::DISEWA]);
        $this->post("/mobil/{$m->id_mobil}/servis", ['tanggal' => '2026-12-05', 'catatan' => 'Ganti oli', 'biaya' => 350000])
            ->assertSessionHas('success', fn ($v) => str_contains($v, 'kembali tersedia'));
        $this->assertTrue($m->fresh()->isTersedia());
        $this->assertSame(['ok', 0.0, 0], [Servis::status()[$m->id_mobil]['level'], Servis::status()[$m->id_mobil]['hari_pakai'], Servis::status()[$m->id_mobil]['bulan']]);

        // Batas bulan: 6 bulan kemudian jatuh tempo walaupun tidak dipakai.
        $this->travelTo(Carbon::parse('2027-06-06'));
        $this->assertSame('jatuh_tempo', Servis::status()[$m->id_mobil]['level']);

        $this->post("/mobil/{$m->id_mobil}/servis", ['tanggal' => '2099-01-01'])->assertSessionHasErrors('tanggal');
    }

    public function test_foto_kondisi_dan_biaya_kerusakan_saat_pengembalian(): void
    {
        $m = $this->mobil();
        $sewa = $this->buatSewa($m); // 2 hari x 300.000
        $dibuat = [];

        try {
            // Serah terima: foto besar diperkecil ke maks 1600px dan disimpan sebagai JPEG.
            $this->post("/sewa/{$sewa->id_sewa}/kondisi", [
                'tahap' => 'serah', 'catatan' => 'Baret kecil pintu kiri',
                'foto' => [UploadedFile::fake()->image('depan.jpg', 3000, 2000), UploadedFile::fake()->image('samping.png', 800, 600)],
            ])->assertSessionHasNoErrors()->assertSessionHas('toast.message', '2 foto ditambahkan.');

            $foto = FotoKondisi::where('id_sewa', $sewa->id_sewa)->get();
            $dibuat = $foto->map(fn ($f) => public_path(FotoKondisi::UPLOAD_DIR.'/'.$f->file))->all();
            $this->assertCount(2, $foto);
            [$w, $h] = getimagesize($dibuat[0]);
            $this->assertSame([1600, 1067], [$w, $h]);
            $this->assertSame('Baret kecil pintu kiri', $sewa->fresh()->catatan_serah);

            $this->get("/sewa/{$sewa->id_sewa}/kondisi")->assertOk()->assertSee('Baret kecil pintu kiri');
            $this->get("/sewa/{$sewa->id_sewa}/kembali")->assertOk()->assertSee($foto[0]->url());

            // Kerusakan tanpa keterangan ditolak.
            $kembali = ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '10:00'];
            $this->post("/sewa/{$sewa->id_sewa}/kembali", [...$kembali, 'biaya_kerusakan' => 250000])->assertSessionHasErrors('catatan_kembali');

            // Pengembalian dengan foto + kerusakan: sewa 600.000 lunas di muka, tagihan tambahan 250.000; dibayar kurang ditolak.
            $this->post("/sewa/{$sewa->id_sewa}/kembali", [...$kembali, 'biaya_kerusakan' => 250000, 'catatan_kembali' => 'Bumper belakang penyok', 'bayar' => 200000])
                ->assertSessionHasErrors('bayar');
            $this->post("/sewa/{$sewa->id_sewa}/kembali", [...$kembali, 'biaya_kerusakan' => 250000, 'catatan_kembali' => 'Bumper belakang penyok',
                'foto' => [UploadedFile::fake()->image('belakang.jpg', 1200, 900)]])->assertSessionHasNoErrors();

            $sewa->refresh();
            $dibuat = FotoKondisi::where('id_sewa', $sewa->id_sewa)->get()->map(fn ($f) => public_path(FotoKondisi::UPLOAD_DIR.'/'.$f->file))->all();
            $this->assertSame([250000, 'Bumper belakang penyok', 850000.0], [$sewa->biaya_kerusakan, $sewa->catatan_kembali, $sewa->total()]);
            $this->assertSame(1, FotoKondisi::where('id_sewa', $sewa->id_sewa)->where('tahap', 'kembali')->count());

            // Laporan & statistik ikut menghitung kerusakan.
            $this->get('/laporan')->assertViewHas('ringkasan', fn ($r) => (float) $r->kerusakan === 250000.0)->assertSee('kerusakan');
            $this->assertSame(850000.0, Statistik::perkiraanBulanIni()['masuk']);
            $this->assertStringContainsString('Biaya kerusakan', WhatsApp::pesan($sewa, PengingatEmail::NOTA));

            // Hapus foto & hapus transaksi membersihkan file.
            $f = FotoKondisi::where('id_sewa', $sewa->id_sewa)->firstOrFail();
            $this->delete("/kondisi/{$f->id}")->assertSessionHas('toast.title', 'Foto dihapus');
            $this->assertFileDoesNotExist(public_path(FotoKondisi::UPLOAD_DIR.'/'.$f->file));
            $this->delete("/sewa/{$sewa->id_sewa}");
            $this->assertSame(0, FotoKondisi::count());
            foreach ($dibuat as $path) {
                $this->assertFileDoesNotExist($path);
            }
        } finally {
            foreach ($dibuat as $path) {
                @unlink($path);
            }
        }
    }

    public function test_ketersediaan_api_dan_mobil_ditahan(): void
    {
        $tersedia = $this->mobil();
        $ditahan = $this->mobil(['no_plat' => 'B 7 SRV', 'status' => 'Disewa']); // servis, tanpa transaksi
        $c = $this->customer();
        $this->actingAs($this->petugas)->post('/sewa', $this->bookingPayload($tersedia, $c));
        $b = Sewa::firstOrFail();

        $q = fn (array $extra = []) => '/sewa/ketersediaan?'.http_build_query([
            'mulai' => $b->mulai()->format('Y-m-d H:i'), 'selesai' => $b->batasKembali()->format('Y-m-d H:i'), ...$extra,
        ]);

        $this->getJson($q())->assertOk()
            ->assertJsonPath("mobil.{$tersedia->id_mobil}", fn ($v) => str_contains($v, $b->id_sewa))
            ->assertJsonPath("mobil.{$ditahan->id_mobil}", fn ($v) => str_contains($v, 'Ditahan'))
            ->assertJsonPath("customer.{$c->id_customer}", fn ($v) => str_contains($v, 'Punya sewa lain'));

        // Saat mengedit booking itu sendiri, jadwalnya tidak dihitung bentrok
        $this->getJson($q(['kecuali' => $b->id_sewa]))->assertJsonMissingPath("mobil.{$tersedia->id_mobil}");

        $this->post('/sewa', $this->bookingPayload($ditahan, $this->customer(2), 10, 1))->assertSessionHasErrors('id_mobil');
    }

    public function test_kalender_menampilkan_jadwal(): void
    {
        $m = $this->mobil();
        $this->actingAs($this->petugas)->post('/sewa', $this->bookingPayload($m, $this->customer()));
        $this->buatSewa($this->mobil(['no_plat' => 'B 3 D']), $this->customer(2), [
            'tlg_sewa' => now()->subDay()->format('Y-m-d'), 'tgl_kembali' => now()->addDay()->format('Y-m-d'),
        ]);

        $this->get('/kalender')->assertOk()->assertSee('Budi 1')->assertSee('Budi 2');
        $this->get('/kalender?mulai='.now()->addDays(30)->format('Y-m-d'))->assertOk()->assertDontSee('Budi 1');
        $this->get("/sewa/create?mobil={$m->id_mobil}&tanggal=".now()->addDays(10)->format('Y-m-d'))->assertOk();
    }

    // ---------------------------------------------------------------- Email pengingat

    private function customerEmail(int $id = 1): Customer
    {
        $c = $this->customer($id);
        $c->update(['email' => "budi{$id}@contoh.test"]);

        return $c;
    }

    public function test_konfirmasi_booking_dan_nota_dikirim_ke_email_customer(): void
    {
        Mail::fake();
        $m = $this->mobil();
        $c = $this->customerEmail();

        $this->actingAs($this->petugas)->post('/sewa', $this->bookingPayload($m, $c))
            ->assertSessionHas('toast.message', fn ($msg) => str_contains($msg, 'Email terkirim'));
        $b = Sewa::firstOrFail();

        Mail::assertSent(SewaMail::class, fn ($mail) => $mail->hasTo('budi1@contoh.test')
            && $mail->jenis === 'konfirmasi' && $mail->sewa->is($b));

        $this->post("/sewa/{$b->id_sewa}/serahkan");
        $this->post("/sewa/{$b->id_sewa}/kembali", [
            'tgl_pengembalian' => $b->tgl_kembali->format('Y-m-d'), 'jam_pengembalian' => '10:00',
        ]);

        Mail::assertSent(SewaMail::class, fn ($mail) => $mail->jenis === 'nota'
            && count($mail->attachments()) === 1);
        $this->assertSame(2, PengingatEmail::where('status', 'terkirim')->count());
    }

    public function test_tanpa_email_tidak_mengirim_apapun(): void
    {
        Mail::fake();
        $this->actingAs($this->petugas)->post('/sewa', $this->bookingPayload($this->mobil(), $this->customer()))
            ->assertSessionHas('toast.message', fn ($msg) => str_contains($msg, 'tanpa email'));

        Mail::assertNothingSent();
        $this->assertSame(0, PengingatEmail::count());
    }

    public function test_pengingat_terjadwal_dikirim_tepat_waktu_dan_tidak_dobel(): void
    {
        Mail::fake();
        $this->travelTo(now()->setTime(8, 0));
        $this->actingAs($this->petugas);

        // Booking besok jam 10:00 (dalam 26 jam -> belum waktunya), sewa berjalan kembali jam 10:00 hari ini (2 jam lagi)
        $this->post('/sewa', $this->bookingPayload($this->mobil(), $this->customerEmail(1), 1, 1));
        $booking = Sewa::dipesan()->firstOrFail();
        $berjalan = $this->buatSewa($this->mobil(['no_plat' => 'B 5 E']), $this->customerEmail(2), [
            'tlg_sewa' => now()->subDay()->format('Y-m-d'), 'jam_sewa' => '10:00',
            'tgl_kembali' => now()->format('Y-m-d'), 'jam_kembali' => '10:00',
        ]);

        $this->artisan('rental:kirim-pengingat')->assertSuccessful();
        Mail::assertSent(SewaMail::class, fn ($m) => $m->jenis === 'kembali' && $m->sewa->is($berjalan));
        Mail::assertNotSent(SewaMail::class, fn ($m) => $m->jenis === 'ambil');

        // Jalankan lagi: tidak boleh dobel
        $this->artisan('rental:kirim-pengingat');
        Mail::assertSent(SewaMail::class, fn ($m) => $m->jenis === 'kembali', 1);

        // 8 jam kemudian: booking masuk jendela 24 jam & konfirmasi sudah > 6 jam -> pengingat ambil.
        // Sewa berjalan lewat batas + toleransi -> email terlambat.
        $this->travel(8)->hours();
        $this->artisan('rental:kirim-pengingat');
        Mail::assertSent(SewaMail::class, fn ($m) => $m->jenis === 'ambil' && $m->sewa->is($booking));
        Mail::assertSent(SewaMail::class, fn ($m) => $m->jenis === 'terlambat' && $m->sewa->is($berjalan));

        $this->artisan('rental:kirim-pengingat');
        Mail::assertSent(SewaMail::class, fn ($m) => $m->jenis === 'terlambat', 1);
    }

    public function test_perpanjang_sewa_mengirim_ulang_pengingat_untuk_batas_baru(): void
    {
        Mail::fake();
        $this->travelTo(now()->setTime(8, 0));
        $this->actingAs($this->petugas);
        $m = $this->mobil();
        $c = $this->customerEmail();
        $payload = [
            'id_mobil' => $m->id_mobil, 'id_customer' => $c->id_customer,
            'tlg_sewa' => now()->format('Y-m-d'), 'jam_sewa' => '08:00',
            'tgl_kembali' => now()->format('Y-m-d'), 'jam_kembali' => '10:00', 'bayar_awal' => 10000000,
        ];
        $sewa = $this->buatSewa($m, $c, $payload);

        // Pengingat kembali (2 jam sebelum batas) lalu terlambat.
        $this->artisan('rental:kirim-pengingat');
        $this->travel(3)->hours();
        $this->artisan('rental:kirim-pengingat');
        Mail::assertSent(SewaMail::class, fn ($x) => $x->jenis === 'kembali', 1);
        Mail::assertSent(SewaMail::class, fn ($x) => $x->jenis === 'terlambat', 1);

        // Halaman edit sewa berjalan menampilkan pembanding perpanjang vs denda.
        $this->get("/sewa/{$sewa->id_sewa}/edit")->assertOk()->assertSee('Perpanjang sewa');

        // Diperpanjang sampai besok 10:00 -> biaya jadi 2 hari.
        $this->put("/sewa/{$sewa->id_sewa}", [...$payload, 'tgl_kembali' => now()->addDay()->format('Y-m-d')])
            ->assertSessionHasNoErrors()->assertSessionHas('toast.message', fn ($v) => str_contains($v, '2 hari'));

        // Mendekati batas baru: pengingat kembali dikirim lagi; lewat batas baru: terlambat dikirim lagi.
        $this->travelTo(now()->addDay()->setTime(8, 30));
        $this->artisan('rental:kirim-pengingat');
        Mail::assertSent(SewaMail::class, fn ($x) => $x->jenis === 'kembali', 2);
        $this->travel(2)->hours();
        $this->artisan('rental:kirim-pengingat');
        Mail::assertSent(SewaMail::class, fn ($x) => $x->jenis === 'terlambat', 2);

        // Booking tidak menampilkan panel perpanjang.
        $this->post('/sewa', $this->bookingPayload($this->mobil(['no_plat' => 'B 5 E']), $this->customer(2)));
        $this->get('/sewa/'.Sewa::dipesan()->value('id_sewa').'/edit')->assertDontSee('Perpanjang sewa');
    }

    public function test_kirim_email_manual_dan_email_gagal_tidak_merusak_transaksi(): void
    {
        $c = $this->customerEmail();
        $sewa = $this->buatSewa($this->mobil(), $c);

        Mail::fake();
        $this->post("/sewa/{$sewa->id_sewa}/email")->assertSessionHas('toast.type', 'success');
        $jenis = Pengingat::jenisSaatIni($sewa);
        $this->assertContains($jenis, ['kembali', 'terlambat']);
        Mail::assertSent(SewaMail::class, fn ($m) => $m->jenis === $jenis);

        // SMTP mati: transaksi tetap jalan, email dicatat gagal
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Connection refused'));
        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '10:00'])
            ->assertSessionHas('toast.type', 'warning');
        $this->assertTrue($sewa->fresh()->isSelesai());
        $this->assertSame('Connection refused', PengingatEmail::where('status', 'gagal')->value('error'));
    }

    public function test_email_dirender_untuk_semua_jenis(): void
    {
        $sewa = $this->buatSewa($this->mobil(), $this->customerEmail());

        foreach (PengingatEmail::LABEL as $jenis => $label) {
            $html = (new SewaMail($sewa, $jenis))->render();
            $this->assertStringContainsString($sewa->id_sewa, $html);
            $this->assertStringContainsString('Avanza', $html);
        }

        $this->get('/petugas')->assertOk()->assertSee('Email pengingat');
        Mail::fake();
        $this->post('/petugas/tes-email', ['tujuan' => 'saya@contoh.test'])->assertSessionHas('toast');
    }

    // ---------------------------------------------------------------- Master data

    public function test_validasi_mobil_dan_customer(): void
    {
        $this->mobil();
        $this->actingAs($this->petugas);

        $this->post('/mobil', ['merk' => 'X', 'no_plat' => 'd 1234 ab', 'warna' => 'Merah', 'tahun' => 2020, 'harga' => 100000])
            ->assertSessionHasErrors(['no_plat', 'gambar']);
        $this->post('/mobil', ['merk' => 'X', 'no_plat' => '1234', 'warna' => 'Merah', 'tahun' => 2020, 'harga' => 100000])
            ->assertSessionHasErrors('no_plat');
        $this->post('/customer', ['nama_customer' => 'A', 'gender' => 'Lainnya', 'no_telpon' => '08ab', 'alamat' => str_repeat('x', 256)])
            ->assertSessionHasErrors(['gender', 'no_telpon', 'alamat', 'foto_identitas']);
    }

    public function test_tambah_ubah_hapus_mobil_dan_customer_dengan_upload(): void
    {
        $public = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rental_test_public_'.uniqid();
        $this->app->usePublicPath($public);
        $this->actingAs($this->petugas);

        $this->post('/mobil', [
            'merk' => 'Xenia', 'no_plat' => 'd 77 xy', 'warna' => 'Putih', 'tahun' => 2021, 'harga' => 250000,
            'gambar' => UploadedFile::fake()->image('mobil.jpg'),
        ])->assertRedirect('/mobil')->assertSessionHasNoErrors();

        $m = Mobil::where('merk', 'Xenia')->firstOrFail();
        $this->assertSame('D 77 XY', $m->no_plat);
        $this->assertFileExists($public.'/img/mobil/'.$m->gambar);

        $this->put("/mobil/{$m->id_mobil}", [
            'merk' => 'Xenia R', 'no_plat' => 'D 77 XY', 'warna' => 'Putih', 'tahun' => 2021, 'harga' => 260000,
            'gambar' => UploadedFile::fake()->image('baru.png'),
        ])->assertSessionHasNoErrors();
        $this->assertSame('Xenia R', $m->fresh()->merk);

        $this->post('/customer', [
            'nama_customer' => 'Siti', 'gender' => 'Perempuan', 'no_telpon' => '081234567890', 'alamat' => 'Jl. Dago 1',
            'foto_identitas' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertRedirect('/customer')->assertSessionHasNoErrors();
        $c = Customer::where('nama_customer', 'Siti')->firstOrFail();
        $this->assertFileExists($public.'/uploads/'.$c->foto_identitas);

        $this->getJson('/customer/cek-telpon?no_telpon=081234567890')->assertJson(['exists' => true]);
        $this->getJson('/customer/cek-telpon?no_telpon=081234567890&kecuali=1')->assertJson(['exists' => false]);
        $this->getJson('/mobil/cek-plat?no_plat=D%2077%20XY')->assertJson(['exists' => true]);

        $this->delete("/customer/{$c->id_customer}")->assertSessionHas('success');
        $gambar = $m->fresh()->gambar;
        $this->delete("/mobil/{$m->id_mobil}")->assertSessionHas('success');
        $this->assertFileDoesNotExist($public.'/img/mobil/'.$gambar);

        File::deleteDirectory($public);
    }

    // ---------------------------------------------------------------- Laporan

    public function test_laporan_csv_dan_nota_pdf(): void
    {
        $sewa = $this->buatSewa();

        $this->get("/laporan/{$sewa->id_sewa}/nota")->assertForbidden();
        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '10:00']);

        $pdf = $this->get("/laporan/{$sewa->id_sewa}/nota")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $csv = $this->get('/laporan/csv?status=Selesai')->assertOk()->streamedContent();
        $this->assertStringContainsString($sewa->id_sewa, $csv);
        $this->assertStringContainsString('600000', $csv);

        $this->get('/laporan?status=Selesai')->assertSee('Rp 600.000');
    }

    public function test_biaya_sewa_wajib_dibayar_lunas_di_muka(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        $this->actingAs($this->petugas);

        // Tanpa bayar / kurang dari biaya sewa (2 hari x 300rb = 600rb) ditolak.
        $this->post('/sewa', $this->sewaPayload($m, $c, ['bayar_awal' => null]))->assertSessionHasErrors('bayar_awal');
        $this->post('/sewa', $this->sewaPayload($m, $c, ['bayar_awal' => 500000]))->assertSessionHasErrors('bayar_awal');
        $this->assertSame(0, Sewa::count());

        $this->post('/sewa', $this->sewaPayload($m, $c, ['bayar_awal' => 650000]))
            ->assertSessionHasNoErrors()->assertSessionHas('toast.message', fn ($v) => str_contains($v, 'lunas') && str_contains($v, 'Kembalian Rp 50.000'));
        $sewa = Sewa::firstOrFail();
        $this->assertSame(600000, $sewa->dp);
        $this->assertTrue($sewa->lunasDiMuka());
        $this->assertSame('Lunas', $sewa->statusBayar());
        $this->get('/sewa')->assertSee('Lunas');

        // Diperpanjang jadi 3 hari (900rb): selisih 300rb wajib dibayar saat itu juga.
        $this->put("/sewa/{$sewa->id_sewa}", $this->sewaPayload($m, $c, ['tgl_kembali' => '2026-12-04', 'bayar_awal' => null]))
            ->assertSessionHasErrors('bayar_awal');
        $this->put("/sewa/{$sewa->id_sewa}", $this->sewaPayload($m, $c, ['tgl_kembali' => '2026-12-04', 'bayar_awal' => 300000]))
            ->assertSessionHasNoErrors()->assertSessionHas('toast.message', fn ($v) => str_contains($v, 'Tambahan Rp 300.000 diterima'));
        $this->assertSame(900000, $sewa->fresh()->dp);

        // Dipersingkat jadi 1 hari (300rb): kelebihan 600rb dikembalikan ke customer.
        $this->put("/sewa/{$sewa->id_sewa}", $this->sewaPayload($m, $c, ['tgl_kembali' => '2026-12-02', 'bayar_awal' => null]))
            ->assertSessionHasNoErrors()->assertSessionHas('toast', fn ($t) => $t['type'] === 'warning' && str_contains($t['message'], 'Kembalikan kelebihan Rp 600.000'));
        $sewa->refresh();
        $this->assertSame(300000, $sewa->dp);
        $this->assertTrue($sewa->lunasDiMuka());

        // Kembali tepat waktu: tidak ada yang perlu dibayar lagi.
        $this->get("/sewa/{$sewa->id_sewa}/kembali")->assertOk()->assertSee('Dibayar di muka')->assertSee('Tidak ada yang perlu dibayar');
        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-02', 'jam_pengembalian' => '10:00'])
            ->assertSessionHasNoErrors()->assertSessionHas('toast.message', fn ($v) => str_contains($v, 'Tanpa tagihan tambahan'));
        $sewa->refresh();
        $this->assertTrue($sewa->isSelesai());
        $this->assertEquals(0, $sewa->bayar);
        $this->assertEquals(0, $sewa->uang_kembali);
        $this->assertEquals(300000, $sewa->totalDibayar());

        $this->get("/laporan/{$sewa->id_sewa}/nota")->assertOk();
        $csv = $this->get('/laporan/csv?status=Selesai')->assertOk()->streamedContent();
        $this->assertStringContainsString(';300000;Lunas;Selesai', $csv);
        $this->get('/laporan')->assertSee('dibayar di muka Rp 300.000');
    }

    public function test_transaksi_lama_dengan_dp_dan_batal_mencatat_pembayaran(): void
    {
        // Transaksi sebelum aturan bayar di muka: baru DP 200rb, sisanya dibayar saat kembali.
        $lama = $this->buatSewa();
        $lama->forceFill(['dp' => 200000])->save();
        $this->assertSame('DP', $lama->fresh()->statusBayar());
        $this->get('/sewa')->assertSee('DP 200.000');

        $kembali = ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '10:00'];
        $this->post("/sewa/{$lama->id_sewa}/kembali", [...$kembali, 'bayar' => 300000])->assertSessionHasErrors('bayar');
        $this->post("/sewa/{$lama->id_sewa}/kembali", [...$kembali, 'bayar' => 400000])->assertSessionHasNoErrors();
        $this->assertEquals(0, $lama->fresh()->uang_kembali);
        $this->assertEquals(600000, $lama->fresh()->totalDibayar());

        // Lunas di muka tapi terlambat: denda tetap ditagih saat kembali.
        $telat = $this->buatSewa($this->mobil(['no_plat' => 'B 3 C']), $this->customer(2));
        $this->post("/sewa/{$telat->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-03', 'jam_pengembalian' => '12:00', 'bayar' => 0])
            ->assertSessionHasErrors('bayar');

        // Batal: pembayaran tetap tercatat dan petugas diingatkan untuk mengembalikan.
        $batal = $this->buatSewa($this->mobil(['no_plat' => 'B 4 C']), $this->customer(3));
        $this->post("/sewa/{$batal->id_sewa}/batal")->assertSessionHas('toast', fn ($t) => str_contains($t['message'], 'sudah membayar Rp 600.000'));
        $this->assertSame(600000, $batal->fresh()->dp);
        $this->assertTrue($batal->fresh()->isBatal());
    }

    public function test_hapus_transaksi_khusus_admin(): void
    {
        $sewa = $this->buatSewa();
        $biasa = Petugas::create(['id_petugas' => 2, 'nama_petugas' => 'Biasa', 'username' => 'biasa', 'password' => Hash::make('rahasia123')]);

        $this->actingAs($biasa)->delete("/sewa/{$sewa->id_sewa}");
        $this->assertNotNull(Sewa::find($sewa->id_sewa));
        $this->get('/laporan')->assertOk()->assertDontSee('value="DELETE"', false);

        $this->actingAs($this->petugas)->delete("/sewa/{$sewa->id_sewa}");
        $this->assertNull(Sewa::find($sewa->id_sewa));
    }

    public function test_blacklist_customer_tidak_bisa_sewa_baru(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        $booking = $this->buatSewa($m, $c, ['tlg_sewa' => now()->addDays(3)->format('Y-m-d'), 'tgl_kembali' => now()->addDays(4)->format('Y-m-d'), 'mode' => 'booking']);
        $this->assertTrue($booking->isDipesan());

        // Petugas biasa tidak bisa memasang blacklist.
        $biasa = Petugas::create(['id_petugas' => 2, 'nama_petugas' => 'Biasa', 'username' => 'biasa', 'password' => Hash::make('rahasia123')]);
        $this->actingAs($biasa)->post("/customer/{$c->id_customer}/blacklist", ['alasan_blacklist' => 'x']);
        $this->assertFalse($c->fresh()->blacklist);
        $this->get("/customer/{$c->id_customer}/edit")->assertOk()->assertDontSee('Masukkan blacklist');

        // Admin: alasan wajib.
        $this->actingAs($this->petugas);
        $this->post("/customer/{$c->id_customer}/blacklist", ['alasan_blacklist' => ''])->assertSessionHasErrorsIn('blacklist', 'alasan_blacklist');
        $this->post("/customer/{$c->id_customer}/blacklist", ['alasan_blacklist' => 'Mobil dikembalikan penyok'])
            ->assertSessionHas('toast', fn ($t) => str_contains($t['message'], '1 booking'));
        $c->refresh();
        $this->assertTrue($c->blacklist);
        $this->assertNotNull($c->tgl_blacklist);

        // Tampil di daftar & form, dan tidak bisa dipilih untuk sewa baru.
        $this->get('/customer')->assertSee('Blacklist');
        $this->get('/customer?blacklist=1')->assertSee('Budi 1');
        $this->get("/customer/{$c->id_customer}/edit")->assertSee('Mobil dikembalikan penyok')->assertSee('Cabut blacklist');
        $this->post('/sewa', $this->sewaPayload($this->mobil(['no_plat' => 'B 9 C']), $c))
            ->assertSessionHasErrors(['id_customer' => 'Budi 1 ada di blacklist: Mobil dikembalikan penyok.']);

        // Booking lama: boleh diubah, tapi mobil tidak bisa diserahkan.
        $this->put("/sewa/{$booking->id_sewa}", $this->sewaPayload($m, $c, [
            'tlg_sewa' => now()->addDays(3)->format('Y-m-d'), 'tgl_kembali' => now()->addDays(5)->format('Y-m-d'),
        ]))->assertSessionHasNoErrors();
        $this->post("/sewa/{$booking->id_sewa}/serahkan")->assertSessionHas('toast', fn ($t) => $t['type'] === 'error');
        $this->assertTrue($booking->fresh()->isDipesan());

        // Booking lain tidak bisa dipindahkan ke customer yang di-blacklist.
        $lain = $this->buatSewa($this->mobil(['no_plat' => 'B 8 C']), $this->customer(2));
        $this->put("/sewa/{$lain->id_sewa}", $this->sewaPayload(Mobil::find($lain->id_mobil), $c))->assertSessionHasErrors('id_customer');

        // Cabut: bisa menyewa lagi.
        $this->delete("/customer/{$c->id_customer}/blacklist");
        $this->assertFalse($c->fresh()->blacklist);
        $this->assertNull($c->fresh()->alasan_blacklist);
        $this->post("/sewa/{$booking->id_sewa}/serahkan")->assertSessionHas('toast', fn ($t) => $t['type'] === 'success');
    }

    public function test_no_identitas_unik_dan_bisa_dicari(): void
    {
        $this->actingAs($this->petugas);
        $c = $this->customer();
        $this->put("/customer/{$c->id_customer}", [
            'nama_customer' => 'Budi 1', 'gender' => 'Laki-laki', 'no_telpon' => '08120000001', 'alamat' => 'Bandung', 'no_identitas' => '3273010101900001',
        ])->assertSessionHasNoErrors();
        $this->assertSame('3273010101900001', $c->fresh()->no_identitas);

        $c2 = $this->customer(2);
        $this->put("/customer/{$c2->id_customer}", [
            'nama_customer' => 'Budi 2', 'gender' => 'Laki-laki', 'no_telpon' => '08120000002', 'alamat' => 'Bandung', 'no_identitas' => '3273010101900001',
        ])->assertSessionHasErrors(['no_identitas' => 'No. KTP/SIM sudah terdaftar untuk customer lain.']);
        $this->put("/customer/{$c2->id_customer}", [
            'nama_customer' => 'Budi 2', 'gender' => 'Laki-laki', 'no_telpon' => '08120000002', 'alamat' => 'Bandung', 'no_identitas' => '12AB',
        ])->assertSessionHasErrors('no_identitas');

        $this->get('/customer?search=32730101')->assertSee('Budi 1')->assertDontSee('Budi 2');
    }

    public function test_log_aktivitas_mencatat_alur_sewa_dan_pembayaran(): void
    {
        $m = $this->mobil();
        $c = $this->customer();
        $sewa = $this->buatSewa($m, $c, ['bayar_awal' => 650000]);

        $buat = LogAktivitas::where('aksi', 'sewa_buat')->firstOrFail();
        $this->assertSame(1, $buat->id_petugas);
        $this->assertSame('Admin Satu', $buat->nama_petugas);
        $this->assertSame(['sewa', $sewa->id_sewa], [$buat->subjek, $buat->subjek_id]);
        $this->assertStringContainsString('Avanza (D 1234 AB) · Budi 1', $buat->keterangan);
        $this->assertSame('Rp 600.000', $buat->rincian['Dibayar']);
        $this->assertSame('Rp 50.000', $buat->rincian['Kembalian']);

        // Perpanjang: hanya yang berubah dicatat, plus tambahan bayar. Simpan tanpa perubahan: tidak dicatat.
        $this->put("/sewa/{$sewa->id_sewa}", $this->sewaPayload($m, $c, ['bayar_awal' => 300000, 'tgl_kembali' => '2026-12-04']));
        $ubah = LogAktivitas::where('aksi', 'sewa_ubah')->firstOrFail();
        $this->assertSame(['Rp 600.000', 'Rp 900.000'], $ubah->rincian['Dibayar']);
        $this->assertSame('Rp 300.000', $ubah->rincian['Tambahan dibayar']);
        $this->assertSame(['03/12/2026 10:00', '04/12/2026 10:00'], $ubah->rincian['Kembali']);
        $this->assertArrayNotHasKey('Mobil', $ubah->rincian);
        $this->put("/sewa/{$sewa->id_sewa}", $this->sewaPayload($m, $c, ['bayar_awal' => null, 'tgl_kembali' => '2026-12-04']));
        $this->assertSame(1, LogAktivitas::where('aksi', 'sewa_ubah')->count());

        // Kembali telat 2 jam: hanya denda 60rb yang dibayar saat kembali.
        $this->post("/sewa/{$sewa->id_sewa}/kembali", ['tgl_pengembalian' => '2026-12-04', 'jam_pengembalian' => '12:00', 'bayar' => 100000]);
        $kembali = LogAktivitas::where('aksi', 'sewa_kembali')->firstOrFail();
        $this->assertSame('Rp 900.000', $kembali->rincian['Dibayar di muka']);
        $this->assertSame('Rp 100.000', $kembali->rincian['Diterima']);
        $this->assertSame('Rp 40.000', $kembali->rincian['Kembalian']);

        $this->delete("/sewa/{$sewa->id_sewa}");
        $this->assertSame(1, LogAktivitas::where('aksi', 'sewa_hapus')->where('subjek_id', $sewa->id_sewa)->count());

        // Halaman log: filter & pencarian.
        $this->get('/aktivitas')->assertOk()->assertSee('Transaksi dihapus')->assertSee('Rp 300.000');
        $this->get('/aktivitas?jenis=hapus')->assertOk()->assertSee('Transaksi dihapus')->assertDontSee('Sewa dibuat');
        $this->get('/aktivitas?jenis=uang')->assertOk()->assertSee('Sewa diubah')->assertSee('Dikembalikan');
        $this->get('/aktivitas?search='.$sewa->id_sewa)->assertOk()->assertSee('Sewa dibuat');
        $this->get('/aktivitas?petugas=99')->assertOk()->assertSee('Belum ada aktivitas');
    }

    public function test_log_aktivitas_data_master_login_dan_khusus_admin(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'salah']);
        $this->post('/login', ['username' => 'tidakada', 'password' => 'x']);
        $this->post('/login', ['username' => 'admin', 'password' => 'rahasia123']);
        $this->assertSame(2, LogAktivitas::where('aksi', 'login_gagal')->count());
        $this->assertSame(1, LogAktivitas::where('aksi', 'login')->where('id_petugas', 1)->count());

        $this->actingAs($this->petugas);
        $c = $this->customer();
        $this->post("/customer/{$c->id_customer}/blacklist", ['alasan_blacklist' => 'Tidak bayar denda']);
        $this->delete("/customer/{$c->id_customer}/blacklist");
        $this->put("/customer/{$c->id_customer}", ['nama_customer' => 'Budi Baru', 'gender' => 'Laki-laki', 'no_telpon' => '08120000001', 'alamat' => 'Bandung']);
        $ubah = LogAktivitas::where('aksi', 'customer_ubah')->firstOrFail();
        $this->assertSame(['Nama' => ['Budi 1', 'Budi Baru']], $ubah->rincian);
        $this->assertSame('Tidak bayar denda', LogAktivitas::where('aksi', 'blacklist_cabut')->firstOrFail()->rincian['Alasan sebelumnya']);

        $m = $this->mobil();
        $this->post("/mobil/{$m->id_mobil}/servis", ['tanggal' => now()->format('Y-m-d'), 'biaya' => 150000]);
        $this->assertSame('Rp 150.000', LogAktivitas::where('aksi', 'mobil_servis')->firstOrFail()->rincian['Biaya']);

        $this->post('/petugas', ['nama_petugas' => 'Baru', 'username' => 'baru', 'peran' => 'petugas', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh']);
        $this->put('/petugas/2/peran', ['peran' => 'admin']);
        $this->assertStringContainsString('petugas → admin', LogAktivitas::where('aksi', 'petugas_peran')->firstOrFail()->keterangan);

        // Petugas biasa tidak bisa membuka log.
        $biasa = Petugas::create(['id_petugas' => 3, 'nama_petugas' => 'Biasa', 'username' => 'biasa', 'password' => Hash::make('rahasia123')]);
        $this->actingAs($biasa)->get('/aktivitas')->assertRedirect('/');
        $this->get('/')->assertDontSee(route('aktivitas'), false);
        $this->actingAs($this->petugas)->get('/')->assertSee(route('aktivitas'), false);
    }
}
