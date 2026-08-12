<?php

namespace App\Livewire\Superadmin;

use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\ReportCategory;
use App\Notifications\AgencyVerificationDecided;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Verifikasi Instansi')]
class VerifikasiInstansi extends Component
{
    #[Url]
    public string $status = 'pending';

    /** @var array<int, string> alasan penolakan per instansi */
    public array $rejectionReasons = [];

    public function setujui(int $agencyId): void
    {
        $agency = $this->pendingAgency($agencyId);

        if (! $agency) {
            return;
        }

        DB::transaction(function () use ($agency) {
            $agency->update([
                'verification_status' => VerificationStatus::Approved,
                'rejection_reason' => null,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            // Hanya klaim kategori yang belum punya instansi tujuan, agar
            // persetujuan instansi baru tidak membajak routing yang berjalan.
            ReportCategory::query()
                ->whereIn('id', $agency->handledCategories()->pluck('report_categories.id'))
                ->whereNull('default_agency_id')
                ->update(['default_agency_id' => $agency->id]);
        });

        Notification::send($agency->users, new AgencyVerificationDecided($agency->fresh()));

        session()->flash('status', "Pendaftaran {$agency->name} disetujui.");
    }

    public function tolak(int $agencyId): void
    {
        $agency = $this->pendingAgency($agencyId);

        if (! $agency) {
            return;
        }

        $reason = trim($this->rejectionReasons[$agencyId] ?? '');

        if ($reason === '') {
            $this->addError("rejectionReasons.{$agencyId}", 'Alasan penolakan wajib diisi.');

            return;
        }

        $agency->update([
            'verification_status' => VerificationStatus::Rejected,
            'rejection_reason' => $reason,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        Notification::send($agency->users, new AgencyVerificationDecided($agency->fresh()));

        unset($this->rejectionReasons[$agencyId]);

        session()->flash('status', "Pendaftaran {$agency->name} ditolak.");
    }

    protected function pendingAgency(int $agencyId): ?Agency
    {
        $agency = Agency::find($agencyId);

        if (! $agency || $agency->verification_status !== VerificationStatus::Pending) {
            session()->flash('error', 'Pendaftaran instansi ini sudah pernah diverifikasi.');

            return null;
        }

        return $agency;
    }

    public function render()
    {
        return view('livewire.superadmin.verifikasi-instansi', [
            'agencies' => Agency::query()
                ->where('verification_status', $this->status)
                ->with(['handledCategories:id,name', 'users:id,agency_id,name,username,email'])
                ->latest()
                ->get(),
            'pendingCount' => Agency::where('verification_status', VerificationStatus::Pending)->count(),
        ]);
    }
}
