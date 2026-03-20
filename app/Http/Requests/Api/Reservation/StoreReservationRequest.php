<?php

namespace App\Http\Requests\Api\Reservation;

use App\Http\Requests\Api\BaseFormRequest;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends BaseFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $hotelId = $this->input('hotel_id');

        return $user && ($user->isAdmin() || ($user->isHotelManager() && $user->hotel_id == $hotelId));
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->route('hotelId') && !$this->has('hotel_id')) {
            $this->merge(['hotel_id' => (int) $this->route('hotelId')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'hotel_id' => [
                'required',
                'integer',
                Rule::exists('hotels', 'id'),
            ],
            'currency' => [
                'nullable',
                'string',
                'size:3',
            ],

            // Customer data (nested)
            'customer' => 'required|array',
            'customer.first_name' => 'required|string|max:255',
            'customer.last_name' => 'required|string|max:255',

            // Room reservations array
            'room_reservations' => 'required|array|min:1',

            // Each room reservation
            'room_reservations.*.room_id' => [
                'required',
                'integer',
                Rule::exists('rooms', 'id'),
            ],
            'room_reservations.*.arrival_date' => 'required|date_format:Y-m-d',
            'room_reservations.*.departure_date' => 'required|date_format:Y-m-d|after:room_reservations.*.arrival_date',
            'room_reservations.*.meal_plan' => 'nullable|string|in:none,breakfast,half_board,full_board',

            // Room guests (nested inside each room reservation)
            'room_reservations.*.room_guests' => 'required|array|min:1',
            'room_reservations.*.room_guests.*.guest_type' => 'required|string|in:adult,child,infant',
            'room_reservations.*.room_guests.*.guest_count' => 'required|integer|min:1',

            // Rates (nested inside each room reservation)
            'room_reservations.*.rates' => 'required|array|min:1',
            'room_reservations.*.rates.*' => [
                'required',
                'integer',
                Rule::exists('rates', 'id'),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'hotel_id.required' => 'O hotel é obrigatório.',
            'hotel_id.exists' => 'O hotel informado não existe.',

            'currency.size' => 'A moeda deve ter exatamente 3 caracteres.',

            'customer.required' => 'Os dados do cliente são obrigatórios.',
            'customer.array' => 'Os dados do cliente devem ser um objeto.',
            'customer.first_name.required' => 'O primeiro nome do cliente é obrigatório.',
            'customer.last_name.required' => 'O último nome do cliente é obrigatório.',

            'room_reservations.required' => 'Pelo menos uma reserva de quarto é obrigatória.',
            'room_reservations.array' => 'As reservas de quartos devem ser um array.',
            'room_reservations.min' => 'Pelo menos uma reserva de quarto é obrigatória.',

            'room_reservations.*.room_id.required' => 'O ID do quarto é obrigatório em cada reserva.',
            'room_reservations.*.room_id.exists' => 'Um dos quartos informados não existe.',
            'room_reservations.*.arrival_date.required' => 'A data de check-in é obrigatória.',
            'room_reservations.*.arrival_date.date_format' => 'A data de check-in deve estar no formato YYYY-MM-DD.',
            'room_reservations.*.departure_date.required' => 'A data de check-out é obrigatória.',
            'room_reservations.*.departure_date.date_format' => 'A data de check-out deve estar no formato YYYY-MM-DD.',
            'room_reservations.*.departure_date.after' => 'A data de check-out deve ser posterior à data de check-in.',
            'room_reservations.*.meal_plan.in' => 'O plano de refeição informado não é válido.',

            'room_reservations.*.room_guests.required' => 'Pelos menos um hóspede é obrigatório para cada quarto.',
            'room_reservations.*.room_guests.array' => 'Os hóspedes devem ser um array.',
            'room_reservations.*.room_guests.min' => 'Pelos menos um hóspede é obrigatório para cada quarto.',
            'room_reservations.*.room_guests.*.guest_type.required' => 'O tipo de hóspede é obrigatório.',
            'room_reservations.*.room_guests.*.guest_type.in' => 'O tipo de hóspede deve ser adult, child ou infant.',
            'room_reservations.*.room_guests.*.guest_count.required' => 'A quantidade de hóspedes é obrigatória.',
            'room_reservations.*.room_guests.*.guest_count.integer' => 'A quantidade de hóspedes deve ser um número inteiro.',
            'room_reservations.*.room_guests.*.guest_count.min' => 'A quantidade de hóspedes deve ser no mínimo 1.',

            'room_reservations.*.rates.required' => 'Pelo menos uma tarifa é obrigatória para cada quarto.',
            'room_reservations.*.rates.array' => 'As tarifas devem ser um array.',
            'room_reservations.*.rates.min' => 'Pelo menos uma tarifa é obrigatória.',
            'room_reservations.*.rates.*.exists' => 'Uma ou mais tarifas não existem.',
        ];
    }
}
