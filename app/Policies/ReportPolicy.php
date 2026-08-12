<?php

namespace App\Policies;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * Detail laporan bisa dilihat pelapor (utama maupun tambahan), petugas
     * instansi tujuan, dan superadmin platform.
     */
    public function view(User $user, Report $report): bool
    {
        return $this->isReporter($user, $report)
            || $this->isAgencyStaff($user, $report)
            || $user->hasRoleOf(UserRole::Superadmin);
    }

    /**
     * Tindak lanjut laporan (terima/tolak/ubah progress) hanya oleh petugas
     * atau admin instansi tujuan laporan.
     */
    public function manage(User $user, Report $report): bool
    {
        return $this->isAgencyStaff($user, $report);
    }

    /**
     * Penugasan petugas lapangan adalah kewenangan admin instansi.
     */
    public function assign(User $user, Report $report): bool
    {
        return $user->hasRoleOf(UserRole::AdminInstansi)
            && $user->belongsToAgency($report->agency_id);
    }

    /**
     * Rating hanya oleh pelapor, setelah laporan selesai.
     */
    public function rate(User $user, Report $report): bool
    {
        return $this->isReporter($user, $report)
            && $report->status === ReportStatus::Selesai;
    }

    /**
     * Chat per laporan: antara pelapor dan petugas instansi terkait.
     */
    public function chat(User $user, Report $report): bool
    {
        return $this->isReporter($user, $report)
            || $this->isAgencyStaff($user, $report);
    }

    /**
     * Warga tidak bisa bergabung ke laporannya sendiri.
     */
    public function join(User $user, Report $report): bool
    {
        return ! $this->isReporter($user, $report);
    }

    protected function isReporter(User $user, Report $report): bool
    {
        if ($report->user_id === $user->id) {
            return true;
        }

        // Pelapor tambahan memiliki baris laporan sendiri yang menunjuk ke sini.
        return Report::query()
            ->where('user_id', $user->id)
            ->where('duplicate_of_report_id', $report->id)
            ->exists();
    }

    protected function isAgencyStaff(User $user, Report $report): bool
    {
        return ($user->hasRoleOf(UserRole::Petugas) || $user->hasRoleOf(UserRole::AdminInstansi))
            && $user->belongsToAgency($report->agency_id);
    }
}
