<?php

namespace Database\Seeders\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Foto laporan contoh yang cocok dengan kejadian yang dilaporkan.
 *
 * Sumbernya foto asli di `database/seeders/photos/<adegan>/`: kategori laporan
 * menentukan foldernya, `before-*` dipakai sebagai bukti kerusakan, dan
 * `after-*` sebagai dokumentasi penanganan pada laporan yang sudah selesai.
 * Berkasnya disalin ke disk foto saat seeding supaya URL-nya sama persis dengan
 * foto unggahan warga.
 *
 * Menambah atau mengganti foto cukup dengan menaruh berkas di folder tersebut —
 * tidak ada daftar nama berkas di kode. Lihat `photos/CREDITS.md` untuk sumber
 * dan lisensi tiap foto.
 */
class DemoPhotoLibrary
{
    /** Tempat menyimpan hasil di disk foto, terpisah dari unggahan warga. */
    protected const DISK_PREFIX = 'reports/demo';

    protected Filesystem $disk;

    /** @var array<string, array<int, string>> daftar berkas per adegan & tahap */
    protected array $files = [];

    public function __construct()
    {
        $this->disk = Storage::disk(config('baiki.photos.disk'));
    }

    public function before(string $categoryName, int $variant = 0): ?string
    {
        return $this->photo($categoryName, 'before', $variant);
    }

    public function after(string $categoryName, int $variant = 0): ?string
    {
        return $this->photo($categoryName, 'after', $variant);
    }

    /**
     * Path relatif disk foto, siap dipakai kolom `report_photos.photo_path`.
     */
    protected function photo(string $categoryName, string $stage, int $variant): ?string
    {
        $scene = $this->sceneFor($categoryName);
        $files = $this->filesFor($scene, $stage);

        if ($files === []) {
            return null;
        }

        // Laporan berurutan pada kategori yang sama memakai foto berbeda,
        // supaya daftar laporan tidak terlihat seperti satu gambar berulang.
        $source = $files[$variant % count($files)];
        $path = self::DISK_PREFIX."/{$scene}/".basename($source);

        if (! $this->disk->exists($path)) {
            $this->disk->put($path, (string) file_get_contents($source));
        }

        return $path;
    }

    /**
     * @return array<int, string>
     */
    protected function filesFor(string $scene, string $stage): array
    {
        $key = "{$scene}/{$stage}";

        if (! isset($this->files[$key])) {
            $matches = glob(database_path("seeders/photos/{$scene}/{$stage}*.{jpg,jpeg,png,webp}"), GLOB_BRACE) ?: [];

            sort($matches);

            $this->files[$key] = $matches;
        }

        return $this->files[$key];
    }

    /**
     * Kategori laporan → folder foto. Dicocokkan lewat kata kunci, bukan daftar
     * nama persis, supaya kategori baru yang serumpun (mis. "Trotoar &
     * Pedestrian") tetap mendapat foto yang masuk akal.
     */
    protected function sceneFor(string $categoryName): string
    {
        $name = mb_strtolower($categoryName);

        return match (true) {
            str_contains($name, 'trotoar') || str_contains($name, 'pedestrian') => 'trotoar',
            str_contains($name, 'jembatan') => 'jembatan',
            str_contains($name, 'marka') => 'marka',
            str_contains($name, 'rambu') => 'rambu',
            str_contains($name, 'apill') || str_contains($name, 'lampu lalu lintas') => 'apill',
            str_contains($name, 'penerangan') || str_contains($name, 'pju') => 'pju',
            default => 'jalan',
        };
    }
}
