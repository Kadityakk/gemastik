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

    /**
     * URL foto yang bisa dipasang langsung di <img>.
     *
     * Untuk disk lokal, URL sengaja dikembalikan relatif terhadap host yang
     * sedang melayani request. Disk `public` menyusun URL absolut dari APP_URL,
     * dan APP_URL hampir selalu berbeda dari host pengembangan (`localhost:8000`
     * saat `composer dev`) — akibatnya <img> menunjuk host yang salah dan foto
     * laporan tampil kosong. Path relatif selalu benar karena `public/storage`
     * adalah symlink di dokumen root yang sama.
     */
    public function getUrlAttribute(): string
    {
        $disk = config('baiki.photos.disk');
        $url = Storage::disk($disk)->url($this->photo_path);

        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            return $url;
        }

        return '/'.ltrim(parse_url($url, PHP_URL_PATH) ?: '', '/');
    }
}
