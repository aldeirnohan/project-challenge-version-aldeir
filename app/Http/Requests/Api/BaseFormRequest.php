<?php

namespace App\Http\Requests\Api;

use App\Exceptions\Api\FormValidationException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class BaseFormRequest extends FormRequest
{
    /**
     * Handle a failed validation attempt.
     *
     * @return void
     *
     * @throws \App\Exceptions\Api\FormValidationException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new FormValidationException($validator);
    }

    /**
     * Handle a failed authorization attempt.
     *
     * @return void
     *
     * @throws HttpResponseException
     */
    protected function failedAuthorization()
    {
        throw new HttpResponseException(
            response()->json([
                'status' => 'fail',
                'message' => 'Access denied',
                'errors' => [],
            ], 403)
        );
    }
}
