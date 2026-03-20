<?php

namespace App\Http\Requests\Api\Reservation;

use App\Http\Requests\Api\BaseFormRequest;
use App\Models\Reservation;
use Illuminate\Validation\Rule;

class UpdateReservationRequest extends BaseFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        // Get the reservation ID from the URL path
        $id = $this->route('id');

        if (!$id) {
            return false;
        }

        $reservation = Reservation::find($id);
        if (!$reservation) {
            return false;
        }

        // Admin or Hotel Manager of the specific hotel
        return $user->isAdmin() || ($user->isHotelManager() && $user->hotel_id == $reservation->hotel_id);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in(['pending', 'confirmed', 'cancelled', 'completed']),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'status.required' => 'O status é obrigatório.',
            'status.in' => 'O status informado não é válido. Deve ser: pending, confirmed, cancelled ou completed.',
        ];
    }
}
