<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\DTOs\ResponseDTO;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Base API Controller for V1 endpoints
 * 
 * Features:
 * - Consistent JSON responses
 * - Error handling
 * - Authentication helpers
 * - Pagination support
 * - Rate limiting ready
 */
abstract class BaseApiController extends Controller
{
    protected $service;
    protected $resource;
    protected $collection;

    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('throttle:api')->only(['store', 'update', 'destroy']);
    }

    /**
     * Display a listing of the resource
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $data = $this->service->getAll($request);
            
            if ($data->hasPages()) {
                return ResponseDTO::paginated($data, 'Resources retrieved successfully')->toResponse();
            }
            
            return ResponseDTO::collection($data->getCollection(), 'Resources retrieved successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Store a newly created resource
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validatedData = $this->validateRequest($request, 'create');
            $resource = $this->service->create($validatedData);
            
            return ResponseDTO::success(
                $this->transformResource($resource),
                'Resource created successfully',
                null,
                201
            )->toResponse();
        } catch (ValidationException $e) {
            return ResponseDTO::validationError($e->errors())->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Display the specified resource
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $resource = $this->service->getById($id);
            
            return ResponseDTO::success(
                $this->transformResource($resource),
                'Resource retrieved successfully'
            )->toResponse();
        } catch (ModelNotFoundException $e) {
            return ResponseDTO::notFound('Resource not found')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Update the specified resource
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $resource = $this->service->getById($id);
            $validatedData = $this->validateRequest($request, 'update', $resource);
            $updatedResource = $this->service->update($id, $validatedData);
            
            return ResponseDTO::success(
                $this->transformResource($updatedResource),
                'Resource updated successfully'
            )->toResponse();
        } catch (ValidationException $e) {
            return ResponseDTO::validationError($e->errors())->toResponse();
        } catch (ModelNotFoundException $e) {
            return ResponseDTO::notFound('Resource not found')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Remove the specified resource
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->delete($id);
            
            return ResponseDTO::success(
                null,
                'Resource deleted successfully'
            )->toResponse();
        } catch (ModelNotFoundException $e) {
            return ResponseDTO::notFound('Resource not found')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Bulk operations endpoint
     */
    public function bulk(Request $request): JsonResponse
    {
        $request->validate([
            'action' => 'required|string|in:delete,update,export',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'data' => 'sometimes|array',
        ]);

        try {
            $result = $this->service->bulkAction(
                $request->input('action'),
                $request->input('ids'),
                $request->input('data', [])
            );

            return ResponseDTO::success($result, 'Bulk operation completed successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Search resources
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:100',
            'limit' => 'sometimes|integer|min:1|max:50',
        ]);

        try {
            $results = $this->service->quickSearch(
                $request->input('q'),
                $request->input('limit', 10)
            );

            return ResponseDTO::collection($results, 'Search completed successfully')->toResponse();
        } catch (\Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Export resources
     */
    public function export(Request $request): mixed
    {
        $request->validate([
            'format' => 'sometimes|string|in:csv,pdf,excel',
            'filters' => 'sometimes|array',
        ]);

        try {
            return $this->service->export($request);
        } catch (\Exception $e) {
            Log::error('Export error: ' . $e->getMessage());
            return ResponseDTO::serverError('Export failed')->toResponse();
        }
    }

    // =====================================
    // Helper Methods
    // =====================================

    /**
     * Validate request data
     */
    protected function validateRequest(Request $request, string $action, $model = null): array
    {
        // Override in child classes to implement specific validation
        return $request->all();
    }

    /**
     * Transform resource for API response
     */
    protected function transformResource($resource): array
    {
        if ($this->resource && class_exists($this->resource)) {
            return (new $this->resource($resource))->toArray($resource);
        }
        
        return $resource->toArray();
    }

    /**
     * Transform collection for API response
     */
    protected function transformCollection($collection): array
    {
        if ($this->collection && class_exists($this->collection)) {
            return $this->collection::collection($collection)->toArray();
        }
        
        return $collection->toArray();
    }

    /**
     * Handle exceptions consistently
     */
    protected function handleException(\Exception $e): JsonResponse
    {
        Log::error('API Error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'request' => request()->all(),
            'user' => auth()->id(),
        ]);

        return match(true) {
            $e instanceof ValidationException => ResponseDTO::validationError($e->errors())->toResponse(),
            $e instanceof ModelNotFoundException => ResponseDTO::notFound('Resource not found')->toResponse(),
            $e instanceof AuthorizationException => ResponseDTO::forbidden('Access denied')->toResponse(),
            $e instanceof \Illuminate\Auth\AuthenticationException => ResponseDTO::unauthorized('Authentication required')->toResponse(),
            default => ResponseDTO::serverError(
                app()->environment('production') ? 'Internal server error' : $e->getMessage()
            )->toResponse()
        };
    }

    /**
     * Get authenticated user
     */
    protected function user()
    {
        return auth()->user();
    }

    /**
     * Check if user has permission
     */
    public function checkPermission(string $permission): bool
    {
        return $this->user()?->can($permission) ?? false;
    }

    /**
     * Get paginated response metadata
     */
    protected function getPaginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'has_more_pages' => $paginator->hasMorePages(),
        ];
    }

    /**
     * Get filtering parameters from request
     */
    protected function getFilters(Request $request): array
    {
        return $request->only([
            'search', 'sort_by', 'sort_order', 'per_page',
            'status', 'date_from', 'date_to', 'active_only'
        ]);
    }

    /**
     * Log API activity
     */
    protected function logActivity(string $action, $resource = null): void
    {
        if (class_exists(\Spatie\Activitylog\Models\Activity::class)) {
            $activity = activity()
                ->causedBy($this->user())
                ->withProperties([
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'api_version' => 'v1',
                ]);

            if ($resource) {
                $activity->performedOn($resource);
            }

            $activity->log($action);
        }
    }
}