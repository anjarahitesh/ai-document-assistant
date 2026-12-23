<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:'.config()->integer('assistant.max_file_kilobytes')]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a file first.',
            'file.uploaded' => 'The file could not be uploaded. It may be too large.',
            'file.extensions' => 'Only PDF files can be used.',
            'file.mimetypes' => 'The file is not a PDF.',
            'file.max' => 'The file is larger than 10 MB.',
        ];
    }
}
