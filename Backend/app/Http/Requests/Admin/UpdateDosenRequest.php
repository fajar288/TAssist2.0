<?php
// app/Http/Requests/Admin/UpdateDosenRequest.php

namespace App\Http\Requests\Admin;

use App\Models\Dosen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateDosenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $dosenId = $this->route('id');
        $userId = Dosen::where('dosen_id', $dosenId)->value('user_id');

        return [
            'nama'            => 'sometimes|string|max:255',
            'email'           => [
                'sometimes', 'email',
                Rule::unique('users', 'email')->ignore($userId, 'user_id'),
            ],
            'nid'             => [
                'sometimes', 'string',
                Rule::unique('dosen', 'nid')->ignore($dosenId, 'dosen_id'),
            ],
            'bidang_keahlian' => 'sometimes|nullable|string|max:255',
            'kuota_bimbingan' => 'sometimes|integer|min:0',
            'profil_singkat'  => 'sometimes|nullable|string|max:1000',
            'status_akun'     => 'sometimes|in:aktif,nonaktif',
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