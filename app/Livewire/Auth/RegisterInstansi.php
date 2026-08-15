<?php

namespace App\Livewire\Auth;

use App\Enums\BaliRegency;
use App\Http\Requests\Auth\RegisterAgencyRequest;
use App\Models\ReportCategory;
use App\Services\RegistrationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Daftar Instansi')]
class RegisterInstansi extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $agency_type = 'Dinas PUPR';

    /** @var array<int, int> */
    public array $category_ids = [];

    public string $regency = '';

    public string $address = '';

    public string $pic_name = '';

    public string $pic_position = '';

    public string $official_email = '';

    public string $official_phone = '';

    public string $username = '';

    public string $password = '';

    public string $password_confirmation = '';

    public $legal_document;

    public bool $submitted = false;

    public function daftar(RegistrationService $registration)
    {
        $validated = $this->validate(
            (new RegisterAgencyRequest)->rules(),
            (new RegisterAgencyRequest)->messages(),
        );

        $registration->registerAgency(
            $validated,
            $this->legal_document->store('legal-documents', 'public'),
            $validated['category_ids'],
        );

        // Tidak langsung login: akun instansi baru aktif setelah diverifikasi.
        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.auth.register-instansi', [
            'categories' => ReportCategory::orderBy('name')->get(['id', 'name']),
            'regencies' => BaliRegency::sorted(),
            'agencyTypes' => [
                'Dinas PUPR',
                'Dinas Perhubungan',
                'Pemerintah Kota/Kabupaten',
                'Lainnya',
            ],
        ]);
    }
}
