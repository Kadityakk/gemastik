<?php

namespace App\Models;

use App\Enums\BaliRegency;
use App\Enums\PhotoType;
use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category_id',
        'agency_id',
        'address_text',
        'regency',
        'latitude',
        'longitude',
        'damage_level',
        'status',
        'rejection_reason',
        'sla_deadline',
        'duplicate_of_report_id',
        'reporter_count',
        'accepted_at',
        'completed_at',
        'volume_alerted_at',
        'sla_reminded_at',
        'sla_escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'regency' => BaliRegency::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'sla_deadline' => 'datetime',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
            'volume_alerted_at' => 'datetime',
            'sla_reminded_at' => 'datetime',
            'sla_escalated_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(ReportCategory::class, 'category_id');
    }

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function duplicateOf()
    {
        return $this->belongsTo(Report::class, 'duplicate_of_report_id');
    }

    public function duplicates()
    {
        return $this->hasMany(Report::class, 'duplicate_of_report_id');
    }

    public function photos()
    {
        return $this->hasMany(ReportPhoto::class);
    }

    public function beforePhotos()
    {
        return $this->photos()->where('type', PhotoType::Before->value);
    }

    public function afterPhotos()
    {
        return $this->photos()->where('type', PhotoType::After->value);
    }

    public function statusHistory()
    {
        return $this->hasMany(ReportStatusHistory::class)->orderBy('changed_at');
    }

    public function assignments()
    {
        return $this->hasMany(ReportAssignment::class);
    }

    public function latestAssignment()
    {
        return $this->hasOne(ReportAssignment::class)->latestOfMany('assigned_at');
    }

    public function rating()
    {
        return $this->hasOne(ReportRating::class);
    }

    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class)->orderBy('sent_at');
    }

    public function escalationLogs()
    {
        return $this->hasMany(EscalationLog::class);
    }

    /**
     * Laporan utama saja — laporan "gabung" adalah baris tersendiri di tabel
     * yang sama dan harus disaring dari listing/peta/statistik.
     */
    public function scopeCanonical(Builder $query): Builder
    {
        return $query->whereNull('duplicate_of_report_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', ReportStatus::openValues());
    }

    public function scopeForAgency(Builder $query, int $agencyId): Builder
    {
        return $query->where('agency_id', $agencyId);
    }

    /**
     * Filter "daerah" pada halaman publik. Nilai disimpan sebagai kolom saat
     * submit, jadi penyaringan tetap satu query tanpa hitung jarak.
     */
    public function scopeInRegency(Builder $query, BaliRegency|string $regency): Builder
    {
        return $query->where('regency', $regency instanceof BaliRegency ? $regency->value : $regency);
    }

    public function isCanonical(): bool
    {
        return $this->duplicate_of_report_id === null;
    }

    /**
     * Laporan induk dari sebuah laporan gabungan (atau dirinya sendiri).
     */
    public function root(): self
    {
        return $this->isCanonical() ? $this : $this->duplicateOf;
    }

    /**
     * Nomor laporan yang aman ditampilkan publik.
     */
    public function publicReference(): string
    {
        return 'LP-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Identitas pelapor versi publik.
     *
     * Halaman informasi laporan terbuka tanpa login, jadi nama, email, dan
     * nomor telepon pelapor tidak pernah ikut dirender — yang ditampilkan hanya
     * daerah asal laporan, cukup untuk konteks tanpa mengungkap siapa pun.
     */
    public function anonymousReporterLabel(): string
    {
        $regency = $this->regency?->shortLabel();

        return $regency !== null ? 'Warga '.$regency : 'Warga Bali';
    }

    public function isOverdue(): bool
    {
        return $this->sla_deadline !== null
            && ! $this->status->isFinal()
            && $this->sla_deadline->isPast();
    }

    /**
     * Selisih hari penyelesaian terhadap batas SLA (positif = terlambat).
     */
    public function delayDays(): ?float
    {
        if ($this->sla_deadline === null || $this->completed_at === null) {
            return null;
        }

        return round($this->sla_deadline->diffInDays($this->completed_at, absolute: false), 2);
    }
}
