<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Interfaces\Services\UserServiceInterface;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    public function __construct(
        private UserServiceInterface $service,
    ) {
        $this->middleware('auth:sanctum');
    }

    #[OA\Get(
        path: '/users',
        summary: 'Get all users (Admin only)',
        description: 'Returns a list of all users with their hotel relationships. Requires admin role.',
        tags: ['Users'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\Response(
        response: 200,
        description: 'List of users',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/User')
        )
    )]
    #[OA\Response(response: 403, description: 'Access denied - Admin role required')]
    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user->isAdmin()) {
            return response()->json(['message' => 'Access denied. Admin role required.'], 403);
        }

        return response()->json($this->service->listAll());
    }

    #[OA\Get(
        path: '/users/profile',
        summary: 'Get current user profile',
        description: 'Returns the authenticated user profile with role info, permissions, and hotel details.',
        tags: ['Users'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\Response(
        response: 200,
        description: 'User profile with permissions',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'user',
                    type: 'object',
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/User'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string', example: 'view_all_hotels')),
                                new OA\Property(property: 'hotel', ref: '#/components/schemas/Hotel', nullable: true),
                            ]
                        ),
                    ]
                ),
            ]
        )
    )]
    public function profile(Request $request)
    {
        $user = $request->user();

        return response()->json($this->service->profile($user));
    }
}
