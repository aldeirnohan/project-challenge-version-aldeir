<?php

namespace App\Http\Requests\Api\Rate;

use App\Http\Requests\Api\BaseFormRequest;

class UpdateRateRequest extends BaseFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only admins and hotel managers can update rates
        $user = $this->user();
        if (!$user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isHotelManager()) {
            // Hotel manager can only update rates for their hotel
            return $user->hotel_id == $this->input('hotel_id');
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'hotel_id' => ['required', 'integer', 'exists:hotels,id'],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'active' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'hotel_id.required' => 'O ID do hotel é obrigatório.',
            'hotel_id.exists' => 'O hotel especificado não existe.',
            'name.required' => 'O nome da taxa é obrigatório.',
            'price.required' => 'O preço é obrigatório.',
            'price.min' => 'O preço deve ser maior que 0.',
            'active.boolean' => 'O status ativo deve ser verdadeiro ou falso.',
        ];
    }
}
