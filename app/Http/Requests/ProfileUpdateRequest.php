<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Nama, email, NIP, jabatan, dan role sengaja tidak ada di sini karena hanya diubah Super Admin. */
class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => preg_replace('/[\s().-]+/', '', $this->input('phone'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photo' => [$this->user()->photo_path ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)\d{8,13}$/'],
            'gender' => ['required', Rule::in(array_keys(User::GENDER_LABELS))],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'after:1900-01-01', 'before:today'],
            'address' => ['required', 'string', 'max:500'],
            'bio' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Pilih foto profil.',
            'photo.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya paling besar 2 MB.',
            'photo.image' => 'Foto harus berupa gambar JPG, PNG, atau WEBP.',
            'photo.mimes' => 'Foto harus berupa gambar JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto paling besar 2 MB.',
            'phone.required' => 'Isi nomor HP.',
            'phone.regex' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            'gender.required' => 'Pilih jenis kelamin.',
            'birth_place.required' => 'Isi tempat lahir.',
            'birth_date.required' => 'Isi tanggal lahir.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'birth_date.after' => 'Tanggal lahir tidak valid.',
            'address.required' => 'Isi alamat tempat tinggal.',
            'address.max' => 'Alamat paling panjang 500 karakter.',
            'bio.max' => 'Keterangan diri paling panjang 500 karakter.',
        ];
    }
}
