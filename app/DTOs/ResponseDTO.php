<?php

namespace App\DTOs;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Base Response DTO for consistent API responses
 */
class ResponseDTO extends BaseDTO
{
    public function __construct(
        public readonly bool $success = true,
        public readonly ?string $message = null,
        public readonly mixed $data = null,
        public readonly ?array $errors = null,
        public readonly ?array $meta = null,
        public readonly int $status_code = 200,
    ) {}

    /**
     * Create success response
     */
    public static function success(
        mixed $data = null,
        string $message = null,
        array $meta = null,
        int $statusCode = 200
    ): self {
        return new self(
            success: true,
            message: $message,
            data: $data,
            meta: $meta,
            status_code: $statusCode
        );
    }

    /**
     * Create error response
     */
    public static function error(
        string $message,
        array $errors = null,
        int $statusCode = 400,
        mixed $data = null
    ): self {
        return new self(
            success: false,
            message: $message,
            errors: $errors,
            data: $data,
            status_code: $statusCode
        );
    }

    /**
     * Create paginated response
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        string $message = null
    ): self {
        return new self(
            success: true,
            message: $message,
            data: $paginator->items(),
            meta: [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'has_more_pages' => $paginator->hasMorePages(),
                ],
                'links' => [
                    'first' => $paginator->url(1),
                    'last' => $paginator->url($paginator->lastPage()),
                    'prev' => $paginator->previousPageUrl(),
                    'next' => $paginator->nextPageUrl(),
                ]
            ]
        );
    }

    /**
     * Create collection response
     */
    public static function collection(
        Collection $collection,
        string $message = null,
        array $meta = null
    ): self {
        return new self(
            success: true,
            message: $message,
            data: $collection->toArray(),
            meta: array_merge([
                'count' => $collection->count()
            ], $meta ?? [])
        );
    }

    /**
     * Convert to array for JSON response
     */
    public function toArray(): array
    {
        $response = [
            'success' => $this->success,
            'message' => $this->message,
            'data' => $this->data,
        ];

        if ($this->errors !== null) {
            $response['errors'] = $this->errors;
        }

        if ($this->meta !== null) {
            $response['meta'] = $this->meta;
        }

        return $response;
    }

    /**
     * Convert to JSON response
     */
    public function toResponse(): \Illuminate\Http\JsonResponse
    {
        return response()->json($this->toArray(), $this->status_code);
    }

    /**
     * Create validation error response
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): self
    {
        return new self(
            success: false,
            message: $message,
            errors: $errors,
            status_code: 422
        );
    }

    /**
     * Create not found response
     */
    public static function notFound(string $message = 'Resource not found'): self
    {
        return new self(
            success: false,
            message: $message,
            status_code: 404
        );
    }

    /**
     * Create unauthorized response
     */
    public static function unauthorized(string $message = 'Unauthorized'): self
    {
        return new self(
            success: false,
            message: $message,
            status_code: 401
        );
    }

    /**
     * Create forbidden response
     */
    public static function forbidden(string $message = 'Forbidden'): self
    {
        return new self(
            success: false,
            message: $message,
            status_code: 403
        );
    }

    /**
     * Create server error response
     */
    public static function serverError(string $message = 'Internal server error'): self
    {
        return new self(
            success: false,
            message: $message,
            status_code: 500
        );
    }
}