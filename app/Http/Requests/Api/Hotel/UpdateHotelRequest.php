<?php

namespace App\Http\Requests\Api\Hotel;

use App\Http\Requests\Api\BaseFormRequest;

class UpdateHotelRequest extends BaseFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only admins can update hotels
        return $this->user() && $this->user()->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $hotelId = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255', 'unique:hotels,name,' . $hotelId],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome do hotel é obrigatório.',
            'name.unique' => 'Este nome de hotel já está registrado.',
            'is_active.boolean' => 'O status ativo deve ser verdadeiro ou falso.',
        ];
    }
}
