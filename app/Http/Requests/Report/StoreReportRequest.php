<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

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

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'category_id' => ['required', 'integer', 'exists:report_categories,id'],

            // Boleh dikosongkan: sistem menyarankan instansi tujuan dari
            // kategori, warga tetap bisa menimpanya secara manual.
            'agency_id' => ['nullable', 'integer', 'exists:agencies,id'],

            'address_text' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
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
            'photos.required' => 'Laporan wajib menyertakan minimal 1 foto.',
            'latitude.required' => 'Lokasi fasilitas wajib ditentukan di peta.',
            'longitude.required' => 'Lokasi fasilitas wajib ditentukan di peta.',
        ];
    }
}
