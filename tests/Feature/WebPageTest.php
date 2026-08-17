<?php

namespace Tests\Feature;

use App\Enums\BaliRegency;
use App\Enums\ReportStatus;
use App\Enums\VerificationStatus;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\RegisterInstansi;
use App\Livewire\Auth\RegisterWarga;
use App\Livewire\Instansi\DaftarLaporan;
use App\Livewire\Instansi\KelolaPetugas;
use App\Livewire\Instansi\TindakLanjut;
use App\Livewire\Publik\Beranda;
use App\Livewire\Publik\DetailLaporanPublik;
use App\Livewire\Publik\InformasiLaporan;
use App\Livewire\Superadmin\VerifikasiInstansi;
use App\Livewire\Warga\BuatLaporan;
use App\Livewire\Warga\DetailLaporan;
use App\Livewire\Warga\RiwayatLaporan;
use App\Models\Agency;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\ApiTestCase;

class WebPageTest extends ApiTestCase
{
    public function test_halaman_publik_bisa_diakses_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('BAIKI');
        $this->get('/peta')->assertOk()->assertSee('Peta Laporan');
        $this->get('/kinerja')->assertOk()->assertSee('Rapor Kinerja Instansi');
        $this->get('/informasi-laporan')->assertOk()->assertSee('Informasi Laporan Warga Bali');
    }

    public function test_informasi_laporan_bisa_disaring_per_daerah(): void
    {
        $denpasar = Report::factory()->inRegency(BaliRegency::Denpasar)->create(['title' => 'Lubang di Renon']);
        $buleleng = Report::factory()->inRegency(BaliRegency::Buleleng)->create(['title' => 'Jembatan retak Singaraja']);

        Livewire::test(InformasiLaporan::class)
            ->assertSee($denpasar->title)
            ->assertSee($buleleng->title)
            ->call('pilihDaerah', BaliRegency::Denpasar->value)
            ->assertSee($denpasar->title)
            ->assertDontSee($buleleng->title)
            ->call('resetFilter')
            ->set('search', 'Singaraja')
            ->assertSee($buleleng->title)
            ->assertDontSee($denpasar->title);
    }

    public function test_laporan_gabungan_tidak_muncul_di_daftar_publik(): void
    {
        $induk = Report::factory()->create(['title' => 'Laporan induk']);
        Report::factory()->create([
            'title' => 'Laporan gabungan',
            'duplicate_of_report_id' => $induk->id,
        ]);

        Livewire::test(InformasiLaporan::class)
            ->assertSee($induk->title)
            ->assertDontSee('Laporan gabungan');
    }

    public function test_detail_laporan_publik_menyembunyikan_identitas_pelapor(): void
    {
        $pelapor = $this->warga(['name' => 'Ketut Sutrisna']);
        $report = Report::factory()->inRegency(BaliRegency::Gianyar)->create(['user_id' => $pelapor->id]);

        $this->get(route('informasi.detail', $report))
            ->assertOk()
            ->assertSee($report->title)
            ->assertSee('Warga Gianyar')
            ->assertDontSee('Ketut Sutrisna');
    }

    public function test_detail_laporan_publik_mengalihkan_laporan_gabungan_ke_induknya(): void
    {
        $induk = Report::factory()->create(['title' => 'Aspal retak di Ubud']);
        $gabungan = Report::factory()->create(['duplicate_of_report_id' => $induk->id]);

        Livewire::test(DetailLaporanPublik::class, ['report' => $gabungan])
            ->assertSet('report.id', $induk->id)
            ->assertSee($induk->title);
    }

    public function test_halaman_masuk_merender_komponen_login(): void
    {
        $this->get('/masuk')->assertOk()->assertSeeLivewire(Login::class);
    }

    public function test_warga_bisa_masuk_dan_diarahkan_ke_dashboardnya(): void
    {
        $warga = $this->warga(['username' => 'andi']);

        Livewire::test(Login::class)
            ->set('login', 'andi')
            ->set('password', 'password')
            ->call('masuk')
            ->assertRedirect('/laporan');

        $this->assertAuthenticatedAs($warga);
    }

    public function test_password_salah_menampilkan_pesan_kesalahan(): void
    {
        $this->warga(['username' => 'andi']);

        Livewire::test(Login::class)
            ->set('login', 'andi')
            ->set('password', 'salah')
            ->call('masuk')
            ->assertHasErrors('login');

        $this->assertGuest();
    }

    public function test_pic_instansi_belum_terverifikasi_tidak_bisa_masuk(): void
    {
        $agency = Agency::factory()->pending()->create();
        $pic = User::factory()->adminInstansi($agency)->create(['username' => 'pic_dinas']);

        Livewire::test(Login::class)
            ->set('login', $pic->username)
            ->set('password', 'password')
            ->call('masuk')
            ->assertHasErrors('login');

        $this->assertGuest();
    }

    public function test_pendaftaran_warga_lewat_web_langsung_masuk(): void
    {
        Livewire::test(RegisterWarga::class)
            ->set('name', 'Rina Warga')
            ->set('username', 'rina')
            ->set('email', 'rina@example.test')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->set('gender', 'perempuan')
            ->set('phone', '081234567890')
            ->call('daftar')
            ->assertRedirect('/laporan');

        $this->assertDatabaseHas('users', ['username' => 'rina']);
        $this->assertAuthenticated();
    }

    public function test_pendaftaran_instansi_lewat_web_berstatus_menunggu_verifikasi(): void
    {
        $category = ReportCategory::factory()->create();

        Livewire::test(RegisterInstansi::class)
            ->set('name', 'Dinas PU Kota Uji')
            ->set('agency_type', 'Dinas PU')
            ->set('category_ids', [$category->id])
            ->set('regency', 'gianyar')
            ->set('address', 'Jl. Uji No. 1')
            ->set('pic_name', 'Budi')
            ->set('pic_position', 'Kabid')
            ->set('official_email', 'dpu@ujikota.go.id')
            ->set('official_phone', '0311234567')
            ->set('username', 'dpu_uji')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->set('legal_document', UploadedFile::fake()->create('sk.pdf', 300, 'application/pdf'))
            ->call('daftar')
            ->assertSet('submitted', true);

        $agency = Agency::where('name', 'Dinas PU Kota Uji')->firstOrFail();

        $this->assertSame(VerificationStatus::Pending, $agency->verification_status);
        $this->assertGuest();
    }

    public function test_warga_membuat_laporan_lewat_form_web(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);

        $this->actingAs($this->warga());

        Livewire::test(BuatLaporan::class)
            ->set('title', 'Jalan berlubang di depan sekolah')
            ->set('description', 'Lubang cukup dalam dan membahayakan pemotor.')
            ->set('category_id', $category->id)
            ->set('address_text', 'Jl. Ahmad Yani No. 10')
            ->set('latitude', -8.670500)
            ->set('longitude', 115.212600)
            ->set('damage_level', 'berat')
            ->set('photos', [$this->photo()])
            ->call('simpan')
            ->assertHasNoErrors();

        $report = Report::firstOrFail();

        $this->assertSame($agency->id, $report->agency_id);
        $this->assertSame(BaliRegency::Denpasar, $report->regency);
        $this->assertSame(1, $report->beforePhotos()->count());
        $this->assertNotNull($report->sla_deadline);
    }

    /**
     * Pilihan instansi di formulir web berdefault "otomatis": selama warga
     * tidak menimpanya, tujuan ditentukan backend dari kategori + kabupaten/kota
     * titik laporan.
     */
    public function test_laporan_diteruskan_ke_instansi_daerah_titik_laporan(): void
    {
        $denpasar = $this->agency(['regency' => BaliRegency::Denpasar->value]);
        $buleleng = $this->agency(['regency' => BaliRegency::Buleleng->value]);

        // default_agency_id sengaja menunjuk Buleleng: kalau routing daerah
        // tidak jalan, laporan Denpasar akan salah mendarat di Buleleng.
        $category = $this->category($buleleng);
        $denpasar->handledCategories()->attach($category->id);
        $buleleng->handledCategories()->attach($category->id);

        $this->actingAs($this->warga());

        Livewire::test(BuatLaporan::class)
            ->set('title', 'Trotoar amblas di Renon')
            ->set('description', 'Ubin trotoar pecah dan membahayakan pejalan kaki.')
            ->set('category_id', $category->id)
            ->set('latitude', -8.670500)
            ->set('longitude', 115.212600)
            ->set('photos', [$this->photo()])
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame($denpasar->id, Report::firstOrFail()->agency_id);
    }

    public function test_warga_bisa_memilih_sendiri_instansi_tujuan_di_form_web(): void
    {
        $otomatis = $this->agency(['regency' => BaliRegency::Denpasar->value]);
        $pilihan = $this->agency(['name' => 'Dinas Perhubungan Kota Denpasar', 'regency' => BaliRegency::Denpasar->value]);

        $category = $this->category($otomatis);
        $otomatis->handledCategories()->attach($category->id);

        $this->actingAs($this->warga());

        Livewire::test(BuatLaporan::class)
            ->set('title', 'Rambu larangan roboh di simpang')
            ->set('description', 'Tiang rambu tertabrak dan menutupi bahu jalan.')
            ->set('category_id', $category->id)
            ->set('latitude', -8.670500)
            ->set('longitude', 115.212600)
            // Instansi yang boleh dipilih tampil di formulir, dikelompokkan
            // per kabupaten/kota.
            ->assertSee($pilihan->name)
            ->set('agency_id', $pilihan->id)
            ->set('photos', [$this->photo()])
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame($pilihan->id, Report::firstOrFail()->agency_id);
    }

    public function test_instansi_tujuan_yang_belum_terverifikasi_ditolak(): void
    {
        $category = $this->category();
        $pending = Agency::factory()->pending()->create();

        $this->actingAs($this->warga());

        Livewire::test(BuatLaporan::class)
            ->set('title', 'Marka jalan pudar di tikungan')
            ->set('description', 'Marka pembatas lajur nyaris tidak terlihat saat hujan.')
            ->set('category_id', $category->id)
            ->set('agency_id', $pending->id)
            ->set('latitude', -8.670500)
            ->set('longitude', 115.212600)
            ->set('photos', [$this->photo()])
            ->call('simpan')
            ->assertHasErrors('agency_id');

        $this->assertSame(0, Report::count());
    }

    public function test_formulir_laporan_menolak_berkas_yang_bukan_gambar(): void
    {
        $this->actingAs($this->warga());

        Livewire::test(BuatLaporan::class)
            ->set('photos', [UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')])
            ->assertHasErrors('photos')
            ->assertSet('photos', []);
    }

    public function test_form_laporan_menawarkan_gabung_ke_laporan_serupa(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);

        $existing = Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'latitude' => -8.670500,
            'longitude' => 115.212600,
        ]);

        $this->actingAs($this->warga());

        Livewire::test(BuatLaporan::class)
            ->set('category_id', $category->id)
            ->set('latitude', -8.670540)
            ->set('longitude', 115.212660)
            ->assertSee($existing->title)
            ->call('gabung', $existing->id)
            ->assertRedirect(route('laporan.detail', $existing));

        $this->assertSame(2, $existing->fresh()->reporter_count);
    }

    public function test_petugas_tidak_bisa_membuka_form_buat_laporan(): void
    {
        $this->actingAs($this->petugas($this->agency()));

        $this->get('/laporan/buat')->assertStatus(403);
    }

    public function test_riwayat_hanya_menampilkan_laporan_milik_sendiri(): void
    {
        $warga = $this->warga();
        $milikSendiri = Report::factory()->create(['user_id' => $warga->id]);
        $milikOrangLain = Report::factory()->create();

        $this->actingAs($warga);

        Livewire::test(RiwayatLaporan::class)
            ->assertSee($milikSendiri->title)
            ->assertDontSee($milikOrangLain->title);
    }

    public function test_detail_laporan_menampilkan_progress_dan_menolak_orang_lain(): void
    {
        $warga = $this->warga();
        $report = Report::factory()->create(['user_id' => $warga->id]);

        $this->actingAs($warga);
        Livewire::test(DetailLaporan::class, ['report' => $report])
            ->assertSee($report->title)
            ->assertSee('Laporan Diterima');

        $this->actingAs($this->warga());
        $this->get(route('laporan.detail', $report))->assertStatus(403);
    }

    public function test_warga_memberi_rating_setelah_laporan_selesai(): void
    {
        $warga = $this->warga();
        $report = Report::factory()->status(ReportStatus::Selesai)->create(['user_id' => $warga->id]);

        $this->actingAs($warga);

        Livewire::test(DetailLaporan::class, ['report' => $report])
            ->set('rating', 4)
            ->set('feedback_text', 'Perbaikannya rapi.')
            ->call('beriRating')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('report_ratings', [
            'report_id' => $report->id,
            'user_id' => $warga->id,
            'rating' => 4,
        ]);
    }

    public function test_dashboard_instansi_menampilkan_statistik_dan_label_volume(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency, ['duplicate_alert_threshold' => 3]);

        Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'title' => 'Laporan ramai pelapor',
            'reporter_count' => 5,
        ]);

        $this->actingAs($this->petugas($agency));

        Livewire::test(DaftarLaporan::class)
            ->assertSee('Laporan ramai pelapor')
            ->assertSee('Banyak Laporan Serupa');
    }

    public function test_beranda_admin_instansi_hanya_menampilkan_laporan_yang_perlu_ditindaklanjuti(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);

        $perluDitindaklanjuti = Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'title' => 'Trotoar amblas depan pasar',
        ]);

        $sudahSelesai = Report::factory()->status(ReportStatus::Selesai)->create([
            'agency_id' => $agency->id,
            'category_id' => $category->id,
            'title' => 'Lampu jalan sudah diperbaiki',
        ]);

        $instansiLain = Report::factory()->create(['title' => 'Laporan instansi tetangga']);

        $this->actingAs($this->adminInstansi($agency));

        Livewire::test(Beranda::class)
            ->assertSee($perluDitindaklanjuti->title)
            ->assertDontSee($sudahSelesai->title)
            ->assertDontSee($instansiLain->title)
            ->assertDontSee('Bagaimana Cara Kerjanya?');
    }

    public function test_beranda_publik_menampilkan_cara_kerja_dan_laporan_terbaru_untuk_warga(): void
    {
        $laporan = Report::factory()->create(['title' => 'Jalan berlubang depan sekolah']);

        $this->actingAs($this->warga());

        Livewire::test(Beranda::class)
            ->assertSee('Bagaimana Cara Kerjanya?')
            ->assertSee('Laporan Terbaru')
            ->assertSee($laporan->title)
            // Ringkasan angka dan sebaran daerah sudah dipindah ke halaman lain.
            ->assertDontSee('Total Laporan')
            ->assertDontSee('Sebaran Laporan per Daerah');
    }

    public function test_petugas_menerima_lalu_menyelesaikan_laporan(): void
    {
        $agency = $this->agency();
        $report = Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $this->category($agency)->id,
        ]);

        $this->actingAs($this->petugas($agency));

        $component = Livewire::test(TindakLanjut::class, ['report' => $report])
            ->call('terima')
            ->assertHasNoErrors();

        $this->assertSame(ReportStatus::Diverifikasi, $report->fresh()->status);

        $component->call('mulaiPengerjaan');
        $this->assertSame(ReportStatus::DalamPengerjaan, $report->fresh()->status);

        // Tanpa foto "sesudah" laporan belum boleh ditutup.
        $component->call('selesaikan')->assertHasErrors('afterPhotos');
        $this->assertSame(ReportStatus::DalamPengerjaan, $report->fresh()->status);

        $component->set('afterPhotos', [$this->photo('sesudah.jpg')])
            ->call('selesaikan')
            ->assertHasNoErrors();

        $this->assertSame(ReportStatus::Selesai, $report->fresh()->status);
        $this->assertSame(1, $report->fresh()->afterPhotos()->count());
    }

    public function test_penolakan_laporan_wajib_beralasan(): void
    {
        $agency = $this->agency();
        $report = Report::factory()->create([
            'agency_id' => $agency->id,
            'category_id' => $this->category($agency)->id,
        ]);

        $this->actingAs($this->petugas($agency));

        Livewire::test(TindakLanjut::class, ['report' => $report])
            ->call('tolak')
            ->assertHasErrors('rejection_reason')
            ->set('rejection_reason', 'Bukan kewenangan kami.')
            ->call('tolak')
            ->assertHasNoErrors();

        $this->assertSame(ReportStatus::Ditolak, $report->fresh()->status);
    }

    public function test_petugas_instansi_lain_tidak_bisa_membuka_tindak_lanjut(): void
    {
        $report = Report::factory()->create(['agency_id' => $this->agency()->id]);

        $this->actingAs($this->petugas($this->agency()));

        $this->get(route('instansi.laporan.detail', $report))->assertStatus(403);
    }

    public function test_admin_instansi_menambah_petugas_lewat_web(): void
    {
        $agency = $this->agency();

        $this->actingAs($this->adminInstansi($agency));

        Livewire::test(KelolaPetugas::class)
            ->set('name', 'Petugas Baru')
            ->set('username', 'petugas_baru')
            ->set('email', 'petugas.baru@dinas.test')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->call('tambah')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'username' => 'petugas_baru',
            'agency_id' => $agency->id,
        ]);
    }

    public function test_superadmin_menyetujui_dan_menolak_pendaftaran_instansi(): void
    {
        $disetujui = Agency::factory()->pending()->create();
        $ditolak = Agency::factory()->pending()->create();

        $category = ReportCategory::factory()->create(['default_agency_id' => null]);
        $disetujui->handledCategories()->attach($category->id);

        $this->actingAs($this->superadmin());

        Livewire::test(VerifikasiInstansi::class)
            ->call('setujui', $disetujui->id)
            ->set("rejectionReasons.{$ditolak->id}", 'Dokumen tidak sah.')
            ->call('tolak', $ditolak->id);

        $this->assertTrue($disetujui->fresh()->isApproved());
        $this->assertSame($disetujui->id, $category->fresh()->default_agency_id);
        $this->assertSame(VerificationStatus::Rejected, $ditolak->fresh()->verification_status);
    }

    public function test_penolakan_instansi_tanpa_alasan_ditolak(): void
    {
        $agency = Agency::factory()->pending()->create();

        $this->actingAs($this->superadmin());

        Livewire::test(VerifikasiInstansi::class)
            ->call('tolak', $agency->id)
            ->assertHasErrors("rejectionReasons.{$agency->id}");

        $this->assertSame(VerificationStatus::Pending, $agency->fresh()->verification_status);
    }

    public function test_warga_tidak_bisa_membuka_halaman_superadmin(): void
    {
        $this->actingAs($this->warga());

        $this->get('/superadmin/instansi')->assertStatus(403);
    }

    /**
     * Livewire::test tidak merender layout, jadi halaman ditembak lewat HTTP
     * agar navbar, menu profil, dan footer ikut teruji per role.
     */
    public function test_halaman_setiap_role_merender_utuh_beserta_layout(): void
    {
        $agency = $this->agency();
        $category = $this->category($agency);

        $warga = $this->warga();
        $report = Report::factory()->create([
            'user_id' => $warga->id,
            'agency_id' => $agency->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($warga);
        foreach (['/', '/laporan', '/laporan/buat', route('laporan.detail', $report)] as $url) {
            $this->get($url)->assertOk()->assertSee('BAIKI');
        }

        $this->actingAs($this->adminInstansi($agency));
        foreach (['/', '/instansi/laporan', '/instansi/petugas', route('instansi.laporan.detail', $report)] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->superadmin());
        $this->get('/superadmin/instansi')->assertOk();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/laporan')->assertRedirect(route('masuk'));
    }

    public function test_pengguna_bisa_keluar(): void
    {
        $this->actingAs($this->warga());

        $this->post('/keluar')->assertRedirect(route('beranda'));

        $this->assertGuest();
    }
}
