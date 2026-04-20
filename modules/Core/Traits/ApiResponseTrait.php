<?php

namespace Modules\Core\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\Response;

trait ApiResponseTrait
{

    protected function sendSuccess(
        $data = null,
        string $message = 'Operation successful',
        int $code = Response::HTTP_OK,
        array $meta = []
    ): JsonResponse {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $code);
    }

    protected function sendCreated(
        $data = null,
        string $message = 'Resource created successfully',
        array $meta = []
    ): JsonResponse {
        return $this->sendSuccess($data, $message, Response::HTTP_CREATED, $meta);
    }

    protected function sendNoContent(string $message = 'Operation successful'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
        ], Response::HTTP_NO_CONTENT);
    }

    protected function sendError(
        string $message = 'Operation failed',
        $errors = null,
        int $code = Response::HTTP_BAD_REQUEST,
        array $meta = []
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $code);
    }

    protected function sendValidationError(
        $errors,
        string $message = 'Validation failed',
        array $meta = []
    ): JsonResponse {
        return $this->sendError($message, $errors, Response::HTTP_UNPROCESSABLE_ENTITY, $meta);
    }

    protected function sendNotFound(string $message = 'Resource not found'): JsonResponse
    {
        return $this->sendError($message, null, Response::HTTP_NOT_FOUND);
    }

    protected function sendUnauthorized(string $message = 'Unauthorized'): JsonResponse
    {
        return $this->sendError($message, null, Response::HTTP_UNAUTHORIZED);
    }

    protected function sendForbidden(string $message = 'Forbidden'): JsonResponse
    {
        return $this->sendError($message, null, Response::HTTP_FORBIDDEN);
    }

    protected function sendPaginated(
        LengthAwarePaginator $paginator,
        $data,
        string $message = 'Data retrieved successfully'
    ): JsonResponse {
        return $this->sendSuccess($data, $message, Response::HTTP_OK, [
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'has_more_pages' => $paginator->hasMorePages(),
            ]
        ]);
    }

    protected function sendResourceCollection(
        $collection,
        string $message = 'Data retrieved successfully',
        array $meta = []
    ): JsonResponse {
        return $this->sendSuccess($collection, $message, Response::HTTP_OK, $meta);
    }

    protected function sendResource(
        $resource,
        string $message = 'Data retrieved successfully',
        array $meta = []
    ): JsonResponse {
        return $this->sendSuccess($resource, $message, Response::HTTP_OK, $meta);
    }
}
