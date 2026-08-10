<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category_id',
        'agency_id',
        'address_text',
        'damage_level',
        'status',
        'rejection_reason',
        'sla_deadline',
        'duplicate_of_report_id',
        'reporter_count',
    ];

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
}
