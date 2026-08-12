<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgencyPerformanceSnapshot extends Model
{
    protected $fillable = [
        'agency_id',
        'period',
        'total_reports',
        'completed_reports',
        'on_time_percentage',
        'avg_delay_days',
        'avg_rating',
    ];

    protected function casts(): array
    {
        return [
            'on_time_percentage' => 'float',
            'avg_delay_days' => 'float',
            'avg_rating' => 'float',
        ];
    }

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }
}
