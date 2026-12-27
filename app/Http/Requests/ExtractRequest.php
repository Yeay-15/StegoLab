<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExtractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'secret' => ['required', 'string', 'max:20000'],
            'stego' => ['required', 'file', 'mimetypes:image/png', 'max:5120'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            'stego.mimetypes' => 'Berkas harus PNG asli (MIME image/png).',
            'stego.max' => 'Ukuran PNG melebihi 5 MB.',
        ];
    }
}
