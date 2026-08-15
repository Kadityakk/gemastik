<?php

namespace App\Livewire\Warga;

use App\Enums\UserRole;
use App\Http\Requests\Report\StoreReportRequest;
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

    /** Ekstensi foto yang diterima; disamakan dengan aturan StoreReportRequest. */
    protected const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public string $title = '';

    public string $description = '';

    // Sengaja tidak diberi tipe: <select> mengirim string kosong saat opsi
    // "tidak ditentukan" dipilih, dan itu dinormalkan ke null sebelum
    // validasi (lihat normalizeEmptySelects()).
    public $category_id = null;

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
     * Saring berkas begitu diunggah, jangan tunggu tombol kirim.
     *
     * Warga yang tidak sengaja memilih PDF atau video akan tahu seketika, dan
     * berkas yang tidak valid dibuang dari daftar supaya tidak ikut terkirim
     * lalu menggagalkan seluruh formulir yang sudah susah payah diisi.
     */
    public function updatedPhotos(): void
    {
        $this->resetErrorBag(['photos', 'photos.*']);

        $maxSizeKb = (int) config('baiki.photos.max_size_kb');
        $maxPerReport = (int) config('baiki.photos.max_per_report');

        $kept = [];
        $problems = [];

        foreach ($this->photos as $photo) {
            $name = $photo->getClientOriginalName();
            $extension = mb_strtolower($photo->getClientOriginalExtension());
            $isImage = str_starts_with((string) $photo->getMimeType(), 'image/')
                && in_array($extension, self::ALLOWED_EXTENSIONS, true);

            if (! $isImage) {
                $problems[] = "\"{$name}\" bukan berkas gambar.";

                continue;
            }

            if ($photo->getSize() > $maxSizeKb * 1024) {
                $problems[] = "\"{$name}\" melebihi batas ".number_format($maxSizeKb / 1024, 1).' MB.';

                continue;
            }

            $kept[] = $photo;
        }

        if (count($kept) > $maxPerReport) {
            $problems[] = "Hanya {$maxPerReport} foto pertama yang dipakai.";
            $kept = array_slice($kept, 0, $maxPerReport);
        }

        $this->photos = $kept;

        if ($problems !== []) {
            $this->addError('photos', implode(' ', $problems).' Unggah foto JPG, JPEG, PNG, atau WEBP.');
        }
    }

    public function hapusFoto(int $index): void
    {
        unset($this->photos[$index]);

        $this->photos = array_values($this->photos);
        $this->resetErrorBag(['photos', 'photos.*']);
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

        $request = new StoreReportRequest;
        $rules = $request->rules();

        // agency_id sengaja tidak ada di formulir — instansi tujuan ditentukan
        // backend dari kategori + kabupaten/kota titik laporan. Aturannya ikut
        // dibuang, karena Livewire menolak memvalidasi properti yang tidak ada.
        unset($rules['agency_id']);

        $validated = $this->validate($rules, $request->messages());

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
        if ($this->category_id === null || $this->category_id === '' || $this->latitude === null || $this->longitude === null) {
            return collect();
        }

        return $duplicates->nearby((int) $this->category_id, $this->latitude, $this->longitude);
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

    /**
     * Berapa bagian formulir yang sudah terisi — dipakai bilah progres.
     */
    public function completedSteps(): int
    {
        return collect([
            $this->title !== '' && $this->description !== '',
            $this->category_id !== null && $this->category_id !== '',
            $this->latitude !== null && $this->longitude !== null,
            $this->photos !== [],
        ])->filter()->count();
    }

    public function render(DuplicateDetectionService $duplicates)
    {
        return view('livewire.warga.buat-laporan', [
            'categories' => ReportCategory::orderBy('name')->get(['id', 'name']),
            'similarReports' => $this->similarReports($duplicates),
            'completedSteps' => $this->completedSteps(),
        ]);
    }
}
