<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Reservation\StoreReservationRequest;
use App\Http\Requests\Api\Reservation\UpdateReservationRequest;
use App\Http\Responses\ApiResponse;
use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ReservationController extends Controller
{
    public function __construct(
        private ReservationService $service,
        private ReservationRepositoryInterface $repository,
    ) {
        $this->middleware('auth:sanctum')->except(['index', 'show', 'byHotel']);
    }

    #[OA\Get(
        path: '/reservations',
        summary: 'Get all reservations with pagination',
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Page number', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Items per page', schema: new OA\Schema(type: 'integer', example: 15)),
            new OA\Parameter(name: 'hotel_id', in: 'query', required: false, description: 'Filter by hotel ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'Filter by status (pending, confirmed, cancelled, completed)', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'customer_id', in: 'query', required: false, description: 'Filter by customer ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Search by customer name', schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[OA\Response(response: 200, description: 'List of reservations with pagination')]
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);

        $filters = [
            'hotel_id' => $request->input('hotel_id'),
            'customer_id' => $request->input('customer_id'),
            'status' => $request->input('status'),
            'search' => $request->input('search'),
        ];

        $reservations = $this->repository->activePaginate($perPage, $page, $filters);

        return response()->json([
            'status' => 'success',
            'data' => $reservations->items(),
            'pagination' => [
                'total' => $reservations->total(),
                'per_page' => $reservations->perPage(),
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
            ],
        ]);
    }

    #[OA\Post(
        path: '/reservations',
        summary: 'Create a new reservation with complete structure',
        tags: ['Reservations'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Reservation data with nested room reservations, guests, and rates',
        content: new OA\JsonContent(
            required: ['hotel_id', 'customer', 'room_reservations'],
            properties: [
                new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
                new OA\Property(property: 'currency', type: 'string', example: 'BRL'),
                new OA\Property(
                    property: 'customer',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'first_name', type: 'string', example: 'Joao'),
                        new OA\Property(property: 'last_name', type: 'string', example: 'Silva'),
                    ]
                ),
                new OA\Property(
                    property: 'room_reservations',
                    type: 'array',
                    items: new OA\Items(
                        type: 'object',
                        properties: [
                            new OA\Property(property: 'room_id', type: 'integer', example: 1),
                            new OA\Property(property: 'arrival_date', type: 'string', format: 'date', example: '2026-03-20'),
                            new OA\Property(property: 'departure_date', type: 'string', format: 'date', example: '2026-03-25'),
                            new OA\Property(property: 'meal_plan', type: 'string', example: 'full_board'),
                            new OA\Property(
                                property: 'room_guests',
                                type: 'array',
                                items: new OA\Items(
                                    type: 'object',
                                    properties: [
                                        new OA\Property(property: 'guest_type', type: 'string', example: 'adult'),
                                        new OA\Property(property: 'guest_count', type: 'integer', example: 2),
                                    ]
                                )
                            ),
                            new OA\Property(property: 'rates', type: 'array', items: new OA\Items(type: 'integer')),
                        ]
                    )
                ),
            ]
        )
    )]
    #[OA\Response(response: 201, description: 'Reservation created successfully with all relations')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - Authorization denied')]
    public function store(StoreReservationRequest $request)
    {
        $data = $request->validated();

        $reservation = $this->service->createWithDetails($data);

        return ApiResponse::success($reservation->toApiArray(), 201)->toResponse($request);
    }

    #[OA\Get(
        path: '/reservations/{id}',
        summary: 'Get a specific reservation',
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Reservation ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Reservation details with all relations')]
    #[OA\Response(response: 404, description: 'Reservation not found')]
    public function show($id)
    {
        $reservation = $this->repository->findActiveWithRelations($id);

        if (!$reservation) {
            return ApiResponse::fail('Reserva não encontrada', [], 404)->toResponse(request());
        }

        return ApiResponse::success($reservation->toApiArray())->toResponse(request());
    }

    #[OA\Put(
        path: '/reservations/{id}',
        summary: 'Update reservation status',
        tags: ['Reservations'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Reservation ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Reservation status to update',
        content: new OA\JsonContent(
            required: ['status'],
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'confirmed', enum: ['pending', 'confirmed', 'cancelled', 'completed']),
            ]
        )
    )]
    #[OA\Response(response: 200, description: 'Reservation updated successfully')]
    #[OA\Response(response: 404, description: 'Reservation not found')]
    #[OA\Response(response: 422, description: 'Validation error or invalid status transition')]
    #[OA\Response(response: 403, description: 'Forbidden - Authorization denied')]
    public function update(UpdateReservationRequest $request, $id)
    {
        $reservation = $this->repository->findActiveWithRelations($id);

        if (!$reservation) {
            return ApiResponse::fail('Reserva não encontrada', [], 404)->toResponse($request);
        }

        $data = $request->validated();

        $updatedReservation = $this->service->updateStatus($id, $data['status']);

        return ApiResponse::success($updatedReservation->toApiArray())->toResponse($request);
    }

    #[OA\Delete(
        path: '/reservations/{id}',
        summary: 'Delete a reservation (soft delete)',
        tags: ['Reservations'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Reservation ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Reservation deleted successfully')]
    #[OA\Response(response: 404, description: 'Reservation not found')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins or hotel managers can delete')]
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $reservation = $this->repository->find($id);

        if (!$reservation) {
            return ApiResponse::fail('Reserva não encontrada', [], 404)->toResponse($request);
        }

        // Authorization check
        if (!$user || !($user->isAdmin() || ($user->isHotelManager() && $user->hotel_id == $reservation->hotel_id))) {
            return ApiResponse::fail('Acesso negado', [], 403)->toResponse($request);
        }

        $this->service->delete($id);

        return ApiResponse::success(['message' => 'Reserva deletada com sucesso'])->toResponse($request);
    }

    #[OA\Get(
        path: '/reservations/hotel/{hotelId}',
        summary: 'Get reservations for a specific hotel',
        tags: ['Reservations'],
        parameters: [
            new OA\Parameter(name: 'hotelId', in: 'path', required: true, description: 'Hotel ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Page number', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Items per page', schema: new OA\Schema(type: 'integer', example: 15)),
        ]
    )]
    #[OA\Response(response: 200, description: 'List of hotel reservations')]
    #[OA\Response(response: 404, description: 'Hotel not found')]
    public function byHotel(Request $request, $hotelId)
    {
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);

        $reservations = $this->repository->byHotel($hotelId)->paginate($perPage, ['*'], 'page', $page);

        if ($reservations->isEmpty() && $page === 1) {
            return response()->json([
                'status' => 'success',
                'data' => [],
                'pagination' => [
                    'total' => 0,
                    'per_page' => $perPage,
                    'current_page' => 1,
                    'last_page' => 1,
                ],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $reservations->items(),
            'pagination' => [
                'total' => $reservations->total(),
                'per_page' => $reservations->perPage(),
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
            ],
        ]);
    }
}
