<?php

namespace App\Http\Requests\Auth;

use App\Enums\BaliRegency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterAgencyRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'agency_type' => ['required', 'string', 'max:120'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'exists:report_categories,id'],

            // Wilayah kerja dipilih dari sembilan kabupaten/kota Bali, bukan
            // teks bebas: nilainya dipakai untuk auto-routing laporan.
            'regency' => ['required', Rule::enum(BaliRegency::class)],
            'address' => ['required', 'string', 'max:500'],
            'pic_name' => ['required', 'string', 'max:255'],
            'pic_position' => ['required', 'string', 'max:120'],
            'official_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'official_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'confirmed', Password::min(8)],

            // Bukti bahwa pendaftar benar instansi berwenang — diperiksa manual
            // oleh superadmin sebelum akun bisa menerima laporan warga.
            'legal_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'legal_document.required' => 'Dokumen legalitas/SK penunjukan wajib diunggah.',
            'category_ids.required' => 'Pilih minimal satu kategori laporan yang ditangani.',
            'regency.required' => 'Pilih kabupaten/kota di Bali yang menjadi wilayah kerja instansi.',
        ];
    }
}
