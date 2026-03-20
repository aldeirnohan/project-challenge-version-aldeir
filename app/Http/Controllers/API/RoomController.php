<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Room\StoreRoomRequest;
use App\Http\Requests\Api\Room\UpdateRoomRequest;
use App\Http\Responses\ApiResponse;
use App\Interfaces\Services\RoomServiceInterface;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class RoomController extends Controller
{
    public function __construct(
        private RoomServiceInterface $service,
    ) {
        $this->middleware('auth:sanctum')->except(['index', 'show', 'byHotel']);
    }

    #[OA\Get(
        path: '/rooms',
        summary: 'Get all rooms with pagination',
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Page number', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Items per page', schema: new OA\Schema(type: 'integer', example: 15)),
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'Filter by status (active)', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'hotel_id', in: 'query', required: false, description: 'Filter by hotel ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Search by name', schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[OA\Response(response: 200, description: 'List of rooms with pagination')]
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);
        $status = $request->input('status');
        $hotelId = $request->input('hotel_id');
        $search = $request->input('search');

        $filters = [
            'status' => $status !== null ? (bool) $status : null,
            'hotel_id' => $hotelId ? (int) $hotelId : null,
            'search' => $search,
        ];

        $rooms = $this->service->list($perPage, $page, $filters);

        return response()->json([
            'status' => 'success',
            'data' => $rooms->items(),
            'pagination' => [
                'total' => $rooms->total(),
                'per_page' => $rooms->perPage(),
                'current_page' => $rooms->currentPage(),
                'last_page' => $rooms->lastPage(),
            ],
        ]);
    }

    #[OA\Post(
        path: '/rooms',
        summary: 'Create a new room',
        tags: ['Rooms'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Room data',
        content: new OA\JsonContent(
            required: ['hotel_id', 'name', 'inventory_count'],
            properties: [
                new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
                new OA\Property(property: 'name', type: 'string', example: 'Suite Room'),
                new OA\Property(property: 'inventory_count', type: 'integer', example: 5, minimum: 1),
                new OA\Property(property: 'active', type: 'boolean', example: true),
            ]
        )
    )]
    #[OA\Response(response: 201, description: 'Room created successfully')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admin or hotel manager can create')]
    public function store(StoreRoomRequest $request)
    {
        $data = $request->validated();

        $room = $this->service->create($data);

        return ApiResponse::success($room->toApiArray(), 201)->toResponse($request);
    }

    #[OA\Get(
        path: '/rooms/{id}',
        summary: 'Get a specific room',
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Room ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Room details')]
    #[OA\Response(response: 404, description: 'Room not found')]
    public function show($id)
    {
        $room = $this->service->find($id);

        if (!$room) {
            return ApiResponse::fail('Room not found', [], 404)->toResponse(request());
        }

        return ApiResponse::success($room->toApiArray())->toResponse(request());
    }

    #[OA\Put(
        path: '/rooms/{id}',
        summary: 'Update a room',
        tags: ['Rooms'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Room ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Room data to update',
        content: new OA\JsonContent(
            required: ['hotel_id', 'name', 'inventory_count'],
            properties: [
                new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
                new OA\Property(property: 'name', type: 'string', example: 'Updated Suite'),
                new OA\Property(property: 'inventory_count', type: 'integer', example: 5, minimum: 1),
                new OA\Property(property: 'active', type: 'boolean', example: true),
            ]
        )
    )]
    #[OA\Response(response: 200, description: 'Room updated successfully')]
    #[OA\Response(response: 404, description: 'Room not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden')]
    public function update(UpdateRoomRequest $request, $id)
    {
        $room = $this->service->find($id);

        if (!$room) {
            return ApiResponse::fail('Room not found', [], 404)->toResponse($request);
        }

        $data = $request->validated();
        $room = $this->service->update($id, $data);

        return ApiResponse::success($room->toApiArray())->toResponse($request);
    }

    #[OA\Delete(
        path: '/rooms/{id}',
        summary: 'Delete a room (soft delete)',
        tags: ['Rooms'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Room ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Room deleted successfully')]
    #[OA\Response(response: 404, description: 'Room not found')]
    #[OA\Response(response: 403, description: 'Forbidden')]
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return ApiResponse::fail('Unauthorized', [], 401)->toResponse($request);
        }

        $room = $this->service->find($id);

        if (!$room) {
            return ApiResponse::fail('Room not found', [], 404)->toResponse($request);
        }

        // Check authorization: admin or hotel manager of that hotel
        if (!$user->isAdmin() && !($user->isHotelManager() && $user->hotel_id == $room->hotel_id)) {
            return ApiResponse::fail('Access denied', [], 403)->toResponse($request);
        }

        $this->service->softDelete($id);

        return ApiResponse::success(['message' => 'Room deleted successfully'])->toResponse($request);
    }

    #[OA\Get(
        path: '/hotels/{hotelId}/rooms',
        summary: 'Get rooms by hotel',
        tags: ['Rooms'],
        parameters: [
            new OA\Parameter(name: 'hotelId', in: 'path', required: true, description: 'Hotel ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'Filter by status (active)', schema: new OA\Schema(type: 'boolean')),
        ]
    )]
    #[OA\Response(response: 200, description: 'List of rooms for the hotel')]
    public function byHotel($hotelId, Request $request)
    {
        $status = $request->input('status');

        $rooms = $this->service->byHotel($hotelId, $status !== null ? (bool) $status : null);

        return response()->json([
            'status' => 'success',
            'data' => $rooms,
        ]);
    }
}
