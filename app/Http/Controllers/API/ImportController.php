<?php

namespace App\Http\Controllers\API;

use App\Enums\ImportTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Import\ImportXMLRequest;
use App\Http\Responses\ApiResponse;
use App\Jobs\ProcessImportJob;
use App\Models\ImportLog;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class ImportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    #[OA\Post(
        path: '/import/hotels',
        summary: 'Import hotels from XML file',
        description: 'Upload an XML file to import hotels. Only admin users can perform imports.',
        tags: ['Import'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['file'],
                properties: [
                    new OA\Property(property: 'file', type: 'string', format: 'binary', description: 'XML file (.xml, max 50MB)'),
                    new OA\Property(property: 'webhook_url', type: 'string', format: 'url', nullable: true, description: 'Optional webhook URL for completion notification'),
                ]
            )
        )
    )]
    #[OA\Response(response: 202, description: 'Import started successfully')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins can import')]
    public function importHotels(ImportXMLRequest $request): ApiResponse
    {
        return $this->dispatchImport($request, ImportTypeEnum::HOTELS);
    }

    #[OA\Post(
        path: '/import/rooms',
        summary: 'Import rooms from XML file',
        description: 'Upload an XML file to import rooms. Only admin users can perform imports.',
        tags: ['Import'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['file'],
                properties: [
                    new OA\Property(property: 'file', type: 'string', format: 'binary', description: 'XML file (.xml, max 50MB)'),
                    new OA\Property(property: 'webhook_url', type: 'string', format: 'url', nullable: true, description: 'Optional webhook URL'),
                ]
            )
        )
    )]
    #[OA\Response(response: 202, description: 'Import started successfully')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins can import')]
    public function importRooms(ImportXMLRequest $request): ApiResponse
    {
        return $this->dispatchImport($request, ImportTypeEnum::ROOMS);
    }

    #[OA\Post(
        path: '/import/rates',
        summary: 'Import rates from XML file',
        description: 'Upload an XML file to import rates. Only admin users can perform imports.',
        tags: ['Import'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['file'],
                properties: [
                    new OA\Property(property: 'file', type: 'string', format: 'binary', description: 'XML file (.xml, max 50MB)'),
                    new OA\Property(property: 'webhook_url', type: 'string', format: 'url', nullable: true, description: 'Optional webhook URL'),
                ]
            )
        )
    )]
    #[OA\Response(response: 202, description: 'Import started successfully')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins can import')]
    public function importRates(ImportXMLRequest $request): ApiResponse
    {
        return $this->dispatchImport($request, ImportTypeEnum::RATES);
    }

    #[OA\Post(
        path: '/import/reservations',
        summary: 'Import reservations from XML file',
        description: 'Upload an XML file to import reservations. Only admin users can perform imports.',
        tags: ['Import'],
        security: [['bearerAuth' => []]],
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['file'],
                properties: [
                    new OA\Property(property: 'file', type: 'string', format: 'binary', description: 'XML file (.xml, max 50MB)'),
                    new OA\Property(property: 'webhook_url', type: 'string', format: 'url', nullable: true, description: 'Optional webhook URL'),
                ]
            )
        )
    )]
    #[OA\Response(response: 202, description: 'Import started successfully')]
    #[OA\Response(response: 422, description: 'Validation error')]
    #[OA\Response(response: 403, description: 'Forbidden - only admins can import')]
    public function importReservations(ImportXMLRequest $request): ApiResponse
    {
        return $this->dispatchImport($request, ImportTypeEnum::RESERVATIONS);
    }

    #[OA\Get(
        path: '/import/status/{correlationId}',
        summary: 'Check import status',
        description: 'Get the current status and progress of an import by its correlation ID.',
        tags: ['Import'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'correlationId', in: 'path', required: true, description: 'Import correlation ID (UUID)', schema: new OA\Schema(type: 'string', format: 'uuid')),
        ]
    )]
    #[OA\Response(
        response: 200,
        description: 'Import status details',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'status', type: 'string', example: 'success'),
                new OA\Property(property: 'data', ref: '#/components/schemas/ImportLog'),
            ]
        )
    )]
    #[OA\Response(response: 404, description: 'Import not found')]
    public function status(string $correlationId): ApiResponse
    {
        $importLog = ImportLog::where('correlation_id', $correlationId)->first();

        if (!$importLog) {
            return ApiResponse::fail(
                'Importação não encontrada.',
                ['correlation_id' => "Nenhuma importação encontrada com o ID: {$correlationId}"],
                404
            );
        }

        return ApiResponse::success($importLog->toApiArray());
    }

    /**
     * Dispatch an import job for the given type.
     */
    private function dispatchImport(ImportXMLRequest $request, ImportTypeEnum $type): ApiResponse
    {
        $file = $request->file('file');
        $xmlContent = file_get_contents($file->getRealPath());
        $correlationId = (string) Str::uuid();

        $importLog = ImportLog::create([
            'user_id' => $request->user()->id,
            'type' => $type,
            'status' => \App\Enums\ImportStatusEnum::PENDING,
            'original_filename' => $file->getClientOriginalName(),
            'correlation_id' => $correlationId,
            'webhook_url' => $request->input('webhook_url'),
        ]);

        ProcessImportJob::dispatch($importLog->id, $xmlContent)
            ->onQueue('imports');

        return ApiResponse::success([
            'message' => "Importação de {$type->label()} iniciada com sucesso.",
            'correlation_id' => $correlationId,
            'import_log' => $importLog->toApiArray(),
        ], 202);
    }
}
