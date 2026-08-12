<?php

namespace App\Models;

use Database\Factories\ReportCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCategory extends Model
{
    /** @use HasFactory<ReportCategoryFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'default_sla_days',
        'default_agency_id',
        'duplicate_alert_threshold',
    ];

    protected function casts(): array
    {
        return [
            'default_sla_days' => 'integer',
            'duplicate_alert_threshold' => 'integer',
        ];
    }

    /**
     * Instansi default untuk auto-suggest instansi tujuan saat warang membuat
     * laporan pada kategori ini.
     */
    public function agency()
    {
        return $this->belongsTo(Agency::class, 'default_agency_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'category_id');
    }

    /**
     * Instansi yang menyatakan menangani kategori ini saat mendaftar.
     */
    public function handlingAgencies()
    {
        return $this->belongsToMany(Agency::class, 'agency_report_category')
            ->withTimestamps();
    }
}
