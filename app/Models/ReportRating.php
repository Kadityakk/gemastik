<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportRating extends Model
{
    protected $fillable = [
        'report_id',
        'user_id',
        'rating',
        'feedback_text',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
