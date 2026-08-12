<?php

namespace App\Models;

use App\Enums\PhotoType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ReportPhoto extends Model
{
    protected $fillable = [
        'report_id',
        'photo_path',
        'type',
        'uploaded_by',
    ];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return [
            'type' => PhotoType::class,
        ];
    }

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk(config('baiki.photos.disk'))->url($this->photo_path);
    }
}
