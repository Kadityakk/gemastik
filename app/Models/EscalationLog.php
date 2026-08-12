<?php

namespace App\Models;

use App\Enums\EscalationType;
use Illuminate\Database\Eloquent\Model;

class EscalationLog extends Model
{
    protected $fillable = [
        'report_id',
        'escalated_to',
        'type',
        'reason',
        'escalated_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => EscalationType::class,
            'escalated_at' => 'datetime',
        ];
    }

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function escalatedTo()
    {
        return $this->belongsTo(User::class, 'escalated_to');
    }
}
