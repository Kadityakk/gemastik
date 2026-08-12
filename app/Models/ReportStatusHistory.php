<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;

class ReportStatusHistory extends Model
{
    protected $table = 'report_status_history';

    protected $fillable = [
        'report_id',
        'status',
        'changed_by',
        'note',
        'changed_at',
    ];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'changed_at' => 'datetime',
        ];
    }

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }
}
