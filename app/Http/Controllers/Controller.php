<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Foundation\Validation\ValidatesRequests;
use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'Project Challenge',
    version: '1.0.0',
    description: "Project Challenge API documentation"
)]
#[OA\Server(
    url: 'http://localhost/api',
    description: 'Project Challenge'
)]

#[OA\SecurityScheme(type: 'http', scheme: 'bearer', securityScheme: 'bearerAuth')]

#[OA\Schema(
    schema: 'SuccessEmptyResponse',
    type: 'object',
    properties: [
        new OA\Property(property: 'status', type: 'string', example: 'success'),
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'string'), example: []),
    ]
)]
#[OA\Schema(
    schema: 'UnauthorizedResponse',
    type: 'object',
    description: 'Unauthorized error',
    properties: [
        new OA\Property(property: 'status', type: 'string', example: 'fail'),
        new OA\Property(property: 'message', type: 'string', example: 'unauthorized error'),
        new OA\Property(property: 'errors', type: 'array', items: new OA\Items(type: 'string'), example: []),
    ]
)]
#[OA\Schema(
    schema: 'NotFoundResponse',
    type: 'object',
    description: 'Not found error',
    properties: [
        new OA\Property(property: 'status', type: 'string', example: 'fail'),
        new OA\Property(property: 'message', type: 'string', example: 'not found error'),
        new OA\Property(property: 'errors', type: 'array', items: new OA\Items(type: 'string'), example: []),
    ]
)]
#[OA\Schema(
    schema: 'ValidationErrorResponse',
    type: 'object',
    description: 'Validation error',
    properties: [
        new OA\Property(property: 'status', type: 'string', example: 'fail'),
        new OA\Property(property: 'message', type: 'string', example: 'form validation error'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            example: ['field' => ['The field is required.']],
        ),
    ]
)]
#[OA\Schema(
    schema: 'ForbiddenResponse',
    type: 'object',
    description: 'Forbidden error',
    properties: [
        new OA\Property(property: 'status', type: 'string', example: 'fail'),
        new OA\Property(property: 'message', type: 'string', example: 'Access denied'),
        new OA\Property(property: 'errors', type: 'array', items: new OA\Items(type: 'string'), example: []),
    ]
)]
#[OA\Schema(
    schema: 'PaginationMeta',
    type: 'object',
    properties: [
        new OA\Property(property: 'total', type: 'integer', example: 50),
        new OA\Property(property: 'per_page', type: 'integer', example: 15),
        new OA\Property(property: 'current_page', type: 'integer', example: 1),
        new OA\Property(property: 'last_page', type: 'integer', example: 4),
    ]
)]

abstract class Controller extends BaseController
{
    use Authorizable, ValidatesRequests;
}
