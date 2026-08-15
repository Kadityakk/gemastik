<?php

namespace App\Models;

use App\Enums\BaliRegency;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use Database\Factories\AgencyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agency extends Model
{
    /** @use HasFactory<AgencyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'category_handled',
        'agency_type',
        'coverage_area',
        'regency',
        'address',
        'pic_name',
        'pic_position',
        'official_email',
        'official_phone',
        'legal_document_path',
        'verification_status',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'regency' => BaliRegency::class,
            'verified_at' => 'datetime',
        ];
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    /**
     * Instansi yang sudah lolos verifikasi superadmin — satu-satunya yang boleh
     * menerima laporan dan tampil di daftar publik.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', VerificationStatus::Approved->value);
    }

    public function scopeInRegency(Builder $query, BaliRegency|string $regency): Builder
    {
        return $query->where('regency', $regency instanceof BaliRegency ? $regency->value : $regency);
    }

    /**
     * Kategori yang instansi ini menjadi tujuan default-nya (auto-routing).
     */
    public function categories()
    {
        return $this->hasMany(ReportCategory::class, 'default_agency_id');
    }

    /**
     * Kategori yang dipilih instansi saat mendaftar sebagai cakupan kerjanya.
     */
    public function handledCategories()
    {
        return $this->belongsToMany(ReportCategory::class, 'agency_report_category')
            ->withTimestamps();
    }

    /**
     * Seluruh akun (PIC/admin instansi + petugas lapangan) milik instansi ini.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function admins()
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', UserRole::AdminInstansi->value);
        });
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function performanceSnapshots()
    {
        return $this->hasMany(AgencyPerformanceSnapshot::class);
    }

    public function isApproved(): bool
    {
        return $this->verification_status === VerificationStatus::Approved;
    }
}
