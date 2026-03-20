<?php

namespace App\Http\Requests\Api\Import;

use App\Http\Requests\Api\BaseFormRequest;
use Illuminate\Validation\Validator;

class ImportXMLRequest extends BaseFormRequest
{
    /**
     * Only admin users can import XML files.
     */
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    /**
     * Validation rules for XML file upload.
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:51200', // 50MB
            ],
            'webhook_url' => [
                'nullable',
                'url',
                'max:2048',
            ],
        ];
    }

    /**
     * Additional validation to ensure the file is valid XML.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $file = $this->file('file');

            if (!$file) {
                return;
            }

            $extension = strtolower($file->getClientOriginalExtension());
            if ($extension !== 'xml') {
                $validator->errors()->add('file', 'O arquivo deve ter extensão .xml.');
                return;
            }

            $content = file_get_contents($file->getRealPath());
            libxml_use_internal_errors(true);
            $parsed = simplexml_load_string($content);
            libxml_clear_errors();

            if ($parsed === false) {
                $validator->errors()->add('file', 'O arquivo não contém XML válido.');
            }
        });
    }

    /**
     * Custom validation messages in Portuguese.
     */
    public function messages(): array
    {
        return [
            'file.required' => 'O arquivo XML é obrigatório.',
            'file.file' => 'O campo deve ser um arquivo válido.',
            'file.max' => 'O arquivo XML não pode exceder 50MB.',
            'webhook_url.url' => 'A URL do webhook deve ser uma URL válida.',
            'webhook_url.max' => 'A URL do webhook não pode exceder 2048 caracteres.',
        ];
    }
}
