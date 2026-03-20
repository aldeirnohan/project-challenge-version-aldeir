<?php

namespace App\Http\Requests\Api\Room;

use App\Http\Requests\Api\BaseFormRequest;

class UpdateRoomRequest extends BaseFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only admins and hotel managers can update rooms
        $user = $this->user();
        if (!$user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isHotelManager()) {
            // Hotel manager can only update rooms for their hotel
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
            'inventory_count' => ['required', 'integer', 'min:1'],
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
            'name.required' => 'O nome da sala é obrigatório.',
            'inventory_count.required' => 'A quantidade disponível é obrigatória.',
            'inventory_count.min' => 'A quantidade deve ser pelo menos 1.',
            'active.boolean' => 'O status ativo deve ser verdadeiro ou falso.',
        ];
    }
}
