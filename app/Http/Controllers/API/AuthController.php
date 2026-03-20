<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AuthLoginRequest;
use App\Http\Requests\Api\AuthRegisterRequest;
use App\Http\Responses\ApiResponse;
use App\Interfaces\Services\AuthServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    public function __construct(
        private AuthServiceInterface $authService,
    ) {}
    #[OA\Post(
        path: '/auth/register',
        summary: 'Register a new user',
        description: 'Creates a new user account with the provided details.',
        tags: ['auth'],
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'johndoe@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'password123'),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'User registered successfully',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(
                    property: 'data',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'user', type: 'object', ref: '#/components/schemas/User'),
                    ]
                ),
            ]
        )
    )]
    #[OA\Response(
        response: 422,
        description: 'Form validation error',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'fail'),
                new OA\Property(property: 'message', type: 'string', example: 'form validation error'),
                new OA\Property(
                    property: 'errors',
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'email',
                            type: 'array',
                            items: new OA\Items(type: 'string', example: 'The email field is required.')
                        ),
                        new OA\Property(
                            property: 'password',
                            type: 'array',
                            items: new OA\Items(type: 'string', example: [
                                'The password field confirmation does not match.',
                                'The password field must be at least 8 characters.',
                            ])
                        ),
                    ]
                ),
            ]
        )
    )]
    public function register(AuthRegisterRequest $request): ApiResponse
    {
        $data = $request->validated();
        $data['role'] = $request->input('role', 'user');
        $data['hotel_id'] = $request->input('hotel_id');

        $responseData = $this->authService->register($data);

        return ApiResponse::success(data: $responseData, statusCode: 201);
    }

    #[OA\Post(
        path: '/auth/login',
        summary: 'Login a existent user',
        description: 'Login a existent user account with the provided credentials.',
        tags: ['auth'],
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'johndoe@example.com'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'password123'),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'User successfully logged in',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(
                    property: 'data',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                        new OA\Property(property: 'token', type: 'string', example: '1|mY3jSgSPNSCdPoeds7xydX1UyblNXYqh22wpjW8o2814f842'),
                    ]
                ),
            ]
        )
    )]
    #[OA\Response(response: 401, ref: '#/components/schemas/UnauthorizedResponse')]
    public function login(AuthLoginRequest $request): ApiResponse
    {
        $credentials = $request->only(['email', 'password']);

        $responseData = $this->authService->login($credentials);

        if ($responseData === false) {
            return ApiResponse::fail(errorMessage: 'unauthorized error', statusCode: 401);
        }

        return ApiResponse::success($responseData);
    }

    #[OA\Get(
        security: [['bearerAuth' => []]],
        path: '/auth/me',
        summary: 'Get logged in user details',
        description: 'Logs out the currently authenticated user.',
        tags: ['auth'],
    )]
    #[OA\Response(
        response: 200,
        description: 'User registered successfully',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(
                    property: 'data',
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'user', type: 'object', ref: '#/components/schemas/User'),
                        new OA\Property(property: 'token', type: 'string', example: '1|mY3jSgSPNSCdPoeds7xydX1UyblNXYqh22wpjW8o2814f842'),
                    ]
                ),
            ]
        )
    )]
    #[OA\Response(response: 401, ref: '#/components/schemas/UnauthorizedResponse')]
    public function me(Request $request): ApiResponse
    {
        $user = $request->user();

        $response = $this->authService->me($user);

        return ApiResponse::success($response);
    }

    #[OA\Delete(
        security: [['bearerAuth' => []]],
        path: '/auth/logout',
        summary: 'Logout a user',
        description: 'Logs out the currently authenticated user.',
        tags: ['auth'],
        responses: [
            new OA\Response(response: 204, description: 'No content'),
        ]
    )]
    public function logout(Request $request): Response
    {
        $this->authService->logout($request->user());

        return response()->noContent();
    }
}
