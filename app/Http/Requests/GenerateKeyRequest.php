<?php

namespace App\Http\Requests;

use App\Services\Crypto\CryptoProfileManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateKeyRequest extends FormRequest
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
        ];
    }
}
