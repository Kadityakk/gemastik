<?php

namespace App\Http\Requests\Report;

use App\Enums\VerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxPhotos = config('baiki.photos.max_per_report');
        $maxSize = config('baiki.photos.max_size_kb');
        $bounds = config('baiki.region.bounds');

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category_id' => ['required', 'integer', 'exists:report_categories,id'],

            // Boleh dikosongkan: instansi tujuan ditentukan otomatis dari
            // kategori + daerah. Form web dan klien API sama-sama boleh
            // menimpanya, tetapi hanya dengan instansi yang sudah terverifikasi
            // — instansi pending belum punya petugas yang bisa menanganinya.
            'agency_id' => [
                'nullable',
                'integer',
                Rule::exists('agencies', 'id')->where('verification_status', VerificationStatus::Approved->value),
            ],

            'address_text' => ['nullable', 'string', 'max:500'],

            // Ruang lingkup BAIKI hanya Provinsi Bali, jadi koordinat di luar
            // kotak batas wilayah ditolak, bukan diterima lalu terbuang.
            'latitude' => ['required', 'numeric', "between:{$bounds['south']},{$bounds['north']}"],
            'longitude' => ['required', 'numeric', "between:{$bounds['west']},{$bounds['east']}"],

            'damage_level' => ['nullable', 'in:ringan,sedang,berat'],

            'photos' => ['required', 'array', 'min:1', "max:{$maxPhotos}"],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$maxSize}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Laporan wajib menyertakan minimal 1 foto kerusakan.',
            'photos.*.image' => 'Berkas yang diunggah harus berupa gambar (JPG, JPEG, PNG, atau WEBP).',
            'photos.*.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal :max KB.',
            'photos.max' => 'Maksimal :max foto per laporan.',
            'latitude.required' => 'Lokasi fasilitas wajib ditentukan di peta.',
            'longitude.required' => 'Lokasi fasilitas wajib ditentukan di peta.',
            'agency_id.exists' => 'Instansi tujuan tidak tersedia atau belum terverifikasi.',
            'latitude.between' => 'Titik lokasi berada di luar wilayah Bali.',
            'longitude.between' => 'Titik lokasi berada di luar wilayah Bali.',
        ];
    }
}
