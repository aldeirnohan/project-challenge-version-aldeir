<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Hotel\StoreHotelRequest;
use App\Http\Requests\Api\Hotel\UpdateHotelRequest;
use App\Http\Responses\ApiResponse;
use App\Interfaces\Services\HotelServiceInterface;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class HotelController extends Controller
{
    public function __construct(
        private HotelServiceInterface $service,
    ) {
        $this->middleware('auth:sanctum')->except(['index', 'show']);
    }

    #[OA\Get(
        path: '/hotels',
        summary: 'Get all hotels with pagination',
        tags: ['Hotels'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Page number', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, description: 'Items per page', schema: new OA\Schema(type: 'integer', example: 15)),
            new OA\Parameter(name: 'status', in: 'query', required: false, description: 'Filter by status (active)', schema: new OA\Schema(type: 'boolean')),
            new OA\Parameter(name: 'search', in: 'query', required: false, description: 'Search by name', schema: new OA\Schema(type: 'string')),
        ]
    )]
    #[OA\Response(response: 200, description: 'List of hotels with pagination')]
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);
        $status = $request->input('status');
        $search = $request->input('search');

        $filters = [
            'status' => $status !== null ? (bool) $status : null,
            'search' => $search,
        ];

        $hotels = $this->service->list($perPage, $page, $filters);

        return response()->json([
            'status' => 'success',
            'data' => $hotels->items(),
            'pagination' => [
                'total' => $hotels->total(),
                'per_page' => $hotels->perPage(),
                'current_page' => $hotels->currentPage(),
                'last_page' => $hotels->lastPage(),
            ],
        ]);
    }

    #[OA\Post(
        path: '/hotels',
        summary: 'Create a new hotel',
        tags: ['Hotels'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Hotel data',
        content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'New Hotel'),
                new OA\Property(property: 'is_active', type: 'boolean', example: true),
            ]
        )
    )]
    #[OA\Response(response: 201, description: 'Hotel created successfully')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins can create')]
    public function store(StoreHotelRequest $request)
    {
        $data = $request->validated();

        $hotel = $this->service->create($data);

        return ApiResponse::success($hotel->toApiArray(), 201)->toResponse($request);
    }

    #[OA\Get(
        path: '/hotels/{id}',
        summary: 'Get a specific hotel',
        tags: ['Hotels'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Hotel ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Hotel details')]
    #[OA\Response(response: 404, description: 'Hotel not found')]
    public function show($id)
    {
        $hotel = $this->service->find($id);

        if (!$hotel) {
            return ApiResponse::fail('Hotel not found', [], 404)->toResponse(request());
        }

        return ApiResponse::success($hotel->toApiArray())->toResponse(request());
    }

    #[OA\Put(
        path: '/hotels/{id}',
        summary: 'Update a hotel',
        tags: ['Hotels'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Hotel ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\RequestBody(
        required: true,
        description: 'Hotel data to update',
        content: new OA\JsonContent(
            required: ['name'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'Updated Hotel'),
                new OA\Property(property: 'is_active', type: 'boolean', example: true),
            ]
        )
    )]
    #[OA\Response(response: 200, description: 'Hotel updated successfully')]
    #[OA\Response(response: 404, description: 'Hotel not found')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins can update')]
    public function update(UpdateHotelRequest $request, $id)
    {
        $hotel = $this->service->find($id);

        if (!$hotel) {
            return ApiResponse::fail('Hotel not found', [], 404)->toResponse($request);
        }

        $data = $request->validated();
        $hotel = $this->service->update($id, $data);

        return ApiResponse::success($hotel->toApiArray())->toResponse($request);
    }

    #[OA\Delete(
        path: '/hotels/{id}',
        summary: 'Delete a hotel (soft delete)',
        tags: ['Hotels'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Hotel ID', schema: new OA\Schema(type: 'integer')),
        ]
    )]
    #[OA\Response(response: 200, description: 'Hotel deleted successfully')]
    #[OA\Response(response: 404, description: 'Hotel not found')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins can delete')]
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        if (!$user || !$user->isAdmin()) {
            return ApiResponse::fail('Access denied', [], 403)->toResponse($request);
        }

        $hotel = $this->service->find($id);

        if (!$hotel) {
            return ApiResponse::fail('Hotel not found', [], 404)->toResponse($request);
        }

        $this->service->softDelete($id);

        return ApiResponse::success(['message' => 'Hotel deleted successfully'])->toResponse($request);
    }
}
