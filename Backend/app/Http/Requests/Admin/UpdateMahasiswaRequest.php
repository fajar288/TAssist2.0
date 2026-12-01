<?php
// app/Http/Requests/Admin/UpdateMahasiswaRequest.php

namespace App\Http\Requests\Admin;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateMahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $mahasiswaId = $this->route('id');
        $mahasiswa = Mahasiswa::where('mahasiswa_id', $mahasiswaId)->first(['user_id', 'nim']);
        $userId = $mahasiswa?->user_id;
        $maxAngkatan = (int) date('Y') + 1;

        $nimRules = ['sometimes', 'string', Rule::unique('mahasiswa', 'nim')->ignore($mahasiswaId, 'mahasiswa_id')];
        if ($this->has('nim') && (string) $this->input('nim') !== (string) ($mahasiswa?->nim ?? '')) {
            array_splice($nimRules, 2, 0, ['numeric', 'digits_between:5,20']);
        }

        return [
            'nama'        => 'sometimes|string|max:255',
            'email'       => [
                'sometimes', 'email',
                Rule::unique('users', 'email')->ignore($userId, 'user_id'),
            ],
            'nim'         => $nimRules,
            'prodi'       => 'sometimes|string|max:255',
            'angkatan'    => "sometimes|integer|min:2000|max:{$maxAngkatan}",
            'topik_ta'    => 'nullable|string|max:500',
            'judul_ta'    => 'nullable|string|max:500',
            'status_akun' => 'sometimes|in:aktif,nonaktif',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validasi gagal',
            'errors'  => $validator->errors(),
        ], 422));
    }
}