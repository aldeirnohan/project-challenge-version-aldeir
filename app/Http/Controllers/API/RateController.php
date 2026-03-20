<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Rate\StoreRateRequest;
use App\Http\Requests\Api\Rate\UpdateRateRequest;
use App\Http\Responses\ApiResponse;
use App\Interfaces\Services\RateServiceInterface;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class RateController extends Controller
{
    public function __construct(
        private RateServiceInterface $service,
    ) {
        $this->middleware('auth:sanctum')->except(['index', 'show', 'byHotel']);
    }

    #[OA\Get(
        path: '/rates',
        summary: 'Get all rates with pagination',
        tags: ['Rates'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Page number', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Items per page', schema: new OA\Schema(type: 'integer', example: 15)),
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'Filter by status (active)', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'hotel_id', in: 'query', required: false, description: 'Filter by hotel ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Search by name', schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[OA\Response(response: 200, description: 'List of rates with pagination')]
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

        $rates = $this->service->list($perPage, $page, $filters);

        return response()->json([
            'status' => 'success',
            'data' => $rates->items(),
            'pagination' => [
                'total' => $rates->total(),
                'per_page' => $rates->perPage(),
                'current_page' => $rates->currentPage(),
                'last_page' => $rates->lastPage(),
            ],
        ]);
    }

    #[OA\Post(
        path: '/rates',
        summary: 'Create a new rate',
        tags: ['Rates'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Rate data',
        content: new OA\JsonContent(
            required: ['hotel_id', 'name', 'price'],
            properties: [
                new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
                new OA\Property(property: 'name', type: 'string', example: 'High Season'),
                new OA\Property(property: 'price', type: 'number', format: 'decimal', example: 250.00, minimum: 0.01),
                new OA\Property(property: 'active', type: 'boolean', example: true),
            ]
        )
    )]
    #[OA\Response(response: 201, description: 'Rate created successfully')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admin or hotel manager can create')]
    public function store(StoreRateRequest $request)
    {
        $data = $request->validated();

        $rate = $this->service->create($data);

        return ApiResponse::success($rate->toApiArray(), 201)->toResponse($request);
    }

    #[OA\Get(
        path: '/rates/{id}',
        summary: 'Get a specific rate',
        tags: ['Rates'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Rate ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Rate details')]
    #[OA\Response(response: 404, description: 'Rate not found')]
    public function show($id)
    {
        $rate = $this->service->find($id);

        if (!$rate) {
            return ApiResponse::fail('Rate not found', [], 404)->toResponse(request());
        }

        return ApiResponse::success($rate->toApiArray())->toResponse(request());
    }

    #[OA\Put(
        path: '/rates/{id}',
        summary: 'Update a rate',
        tags: ['Rates'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Rate ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Rate data to update',
        content: new OA\JsonContent(
            required: ['hotel_id', 'name', 'price'],
            properties: [
                new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
                new OA\Property(property: 'name', type: 'string', example: 'Updated Rate'),
                new OA\Property(property: 'price', type: 'number', format: 'decimal', example: 300.00, minimum: 0.01),
                new OA\Property(property: 'active', type: 'boolean', example: true),
            ]
        )
    )]
    #[OA\Response(response: 200, description: 'Rate updated successfully')]
    #[OA\Response(response: 404, description: 'Rate not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden')]
    public function update(UpdateRateRequest $request, $id)
    {
        $rate = $this->service->find($id);

        if (!$rate) {
            return ApiResponse::fail('Rate not found', [], 404)->toResponse($request);
        }

        $data = $request->validated();
        $rate = $this->service->update($id, $data);

        return ApiResponse::success($rate->toApiArray())->toResponse($request);
    }

    #[OA\Delete(
        path: '/rates/{id}',
        summary: 'Delete a rate (soft delete)',
        tags: ['Rates'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Rate ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Rate deleted successfully')]
    #[OA\Response(response: 404, description: 'Rate not found')]
    #[OA\Response(response: 403, description: 'Forbidden')]
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        if (!$user) {
            return ApiResponse::fail('Unauthorized', [], 401)->toResponse($request);
        }

        $rate = $this->service->find($id);

        if (!$rate) {
            return ApiResponse::fail('Rate not found', [], 404)->toResponse($request);
        }

        // Check authorization: admin or hotel manager of that hotel
        if (!$user->isAdmin() && !($user->isHotelManager() && $user->hotel_id == $rate->hotel_id)) {
            return ApiResponse::fail('Access denied', [], 403)->toResponse($request);
        }

        $this->service->softDelete($id);

        return ApiResponse::success(['message' => 'Rate deleted successfully'])->toResponse($request);
    }

    #[OA\Get(
        path: '/hotels/{hotelId}/rates',
        summary: 'Get rates by hotel',
        tags: ['Rates'],
        parameters: [
            new OA\Parameter(name: 'hotelId', in: 'path', required: true, description: 'Hotel ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'Filter by status (active)', schema: new OA\Schema(type: 'boolean')),
        ]
    )]
    #[OA\Response(response: 200, description: 'List of rates for the hotel')]
    public function byHotel($hotelId, Request $request)
    {
        $status = $request->input('status');

        $rates = $this->service->byHotel($hotelId, $status !== null ? (bool) $status : null);

        return response()->json([
            'status' => 'success',
            'data' => $rates,
        ]);
    }
}
