<?php

namespace App\Livewire\Warga;

use App\Enums\UserRole;
use App\Http\Requests\Report\StoreReportRequest;
use App\Models\Agency;
use App\Models\Report;
use App\Models\ReportCategory;
use App\Services\DuplicateDetectionService;
use App\Services\ReportSubmissionService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Buat Laporan')]
class BuatLaporan extends Component
{
    use WithFileUploads;

    public string $title = '';

    public string $description = '';

    // Sengaja tidak diberi tipe: <select> mengirim string kosong saat opsi
    // "otomatis/tidak ditentukan" dipilih, dan itu dinormalkan ke null sebelum
    // validasi (lihat normalized()).
    public $category_id = null;

    public $agency_id = null;

    public $damage_level = '';

    public string $address_text = '';

    public ?float $latitude = null;

    public ?float $longitude = null;

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRoleOf(UserRole::Warga), 403);
    }

    /**
     * Auto-suggest instansi tujuan begitu kategori dipilih; warga tetap bisa
     * menggantinya secara manual lewat dropdown instansi.
     */
    public function updatedCategoryId($value): void
    {
        $this->agency_id = ReportCategory::find($value)?->default_agency_id;
    }

    /**
     * Dipanggil peta saat pin dipindahkan.
     */
    public function setLocation(float $latitude, float $longitude): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;

        if ($this->address_text === '') {
            $this->address_text = $this->reverseGeocode($latitude, $longitude) ?? '';
        }
    }

    /**
     * Bergabung ke laporan serupa alih-alih membuat laporan baru terpisah.
     */
    public function gabung(int $reportId, ReportSubmissionService $submissions)
    {
        $report = Report::findOrFail($reportId);

        if (! auth()->user()->can('join', $report)) {
            $this->addError('gabung', 'Anda sudah tercatat sebagai pelapor pada laporan ini.');

            return null;
        }

        $result = $submissions->join(auth()->user(), $report);

        session()->flash('status', 'Anda tercatat sebagai pelapor tambahan. Laporan ini kini dilaporkan oleh '
            .$result['report']->reporter_count.' warga.');

        return redirect()->route('laporan.detail', $result['report']);
    }

    public function simpan(ReportSubmissionService $submissions)
    {
        $this->normalizeEmptySelects();

        $validated = $this->validate((new StoreReportRequest)->rules(), (new StoreReportRequest)->messages());

        $report = $submissions->submit(auth()->user(), $validated, $this->photos);

        session()->flash('status', 'Laporan berhasil dibuat dan diteruskan ke instansi tujuan.');

        return redirect()->route('laporan.detail', $report);
    }

    /**
     * <select> mengirim "" untuk opsi kosong; aturan `nullable` hanya melewati
     * nilai null, jadi konversinya dilakukan sebelum validasi.
     */
    protected function normalizeEmptySelects(): void
    {
        $this->category_id = $this->category_id === '' ? null : $this->category_id;
        $this->agency_id = $this->agency_id === '' ? null : $this->agency_id;
        $this->damage_level = $this->damage_level === '' ? null : $this->damage_level;
        $this->address_text = trim($this->address_text);
    }

    /**
     * Laporan serupa dihitung ulang tiap render sehingga selalu mengikuti
     * kategori & titik lokasi terbaru yang dipilih warga.
     *
     * @return Collection<int, Report>
     */
    protected function similarReports(DuplicateDetectionService $duplicates): Collection
    {
        if ($this->category_id === null || $this->latitude === null || $this->longitude === null) {
            return collect();
        }

        return $duplicates->nearby($this->category_id, $this->latitude, $this->longitude);
    }

    /**
     * Alamat otomatis dari koordinat (Nominatim/OpenStreetMap). Kegagalan
     * jaringan tidak boleh menggagalkan pelaporan — alamat tetap bisa diketik.
     */
    protected function reverseGeocode(float $latitude, float $longitude): ?string
    {
        try {
            $response = Http::timeout(3)
                ->withHeaders(['User-Agent' => 'BAIKI/1.0'])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'format' => 'json',
                    'accept-language' => 'id',
                ]);

            return $response->successful() ? $response->json('display_name') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function render(DuplicateDetectionService $duplicates)
    {
        return view('livewire.warga.buat-laporan', [
            'categories' => ReportCategory::with('agency:id,name')->orderBy('name')->get(),
            'agencies' => Agency::where('verification_status', 'approved')->orderBy('name')->get(['id', 'name']),
            'similarReports' => $this->similarReports($duplicates),
        ]);
    }
}
