<?php

namespace App\Http\Requests;

use App\Services\Crypto\CryptoProfileManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmbedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $validProfiles = array_keys(app(CryptoProfileManager::class)->catalog());

        return [
            'profile' => ['required', Rule::in($validProfiles)],
            'algorithm' => ['required', 'string', 'max:64'],
            'message' => ['required', 'string', 'min:1', 'max:10000'],
            'secret' => ['required', 'string', 'max:20000'],
            'cover' => ['required', 'file', 'mimetypes:image/png', 'max:5120'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            'cover.mimetypes' => 'Berkas harus PNG asli (MIME image/png), bukan sekadar ekstensi .png.',
            'cover.max' => 'Ukuran PNG melebihi 5 MB.',
            'message.max' => 'Pesan terlalu panjang untuk demo (maks 10.000 karakter).',
        ];
    }

    protected function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $profile = (string) $this->input('profile');
            $algorithm = (string) $this->input('algorithm');
            if ($profile !== '' && $algorithm !== '' && ! app(CryptoProfileManager::class)->isValidCombo($profile, $algorithm)) {
                $validator->errors()->add('algorithm', 'Kombinasi profil/algoritma tidak valid.');
            }
        });
    }
}
