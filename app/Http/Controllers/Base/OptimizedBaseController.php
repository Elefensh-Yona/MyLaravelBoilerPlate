<?php

namespace App\Http\Controllers\Base;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;

/**
 * Enhanced Base Controller for Laravel Boilerplate
 * 
 * Features:
 * - Performance-optimized with caching
 * - Consistent API responses
 * - Automated validation handling
 * - DTO integration
 * - Export functionality
 * - Bulk operations support
 */
abstract class OptimizedBaseController extends Controller
{
    protected $service;
    protected $rulesClass;
    protected $viewName;
    protected $dataVariableName;
    protected $modelClass;
    protected $dtoClass;
    protected $routeName;
    protected $cachePrefix;
    protected $cacheTtl = 600; // 10 minutes default

    public function __construct(
        $service,
        $rulesClass,
        $viewName,
        $dataVariableName,
        $modelClass,
        $dtoClass = null,
        $routeName = null
    ) {
        $this->service = $service;
        $this->rulesClass = $rulesClass;
        $this->viewName = $viewName;
        $this->dataVariableName = $dataVariableName;
        $this->modelClass = $modelClass;
        $this->dtoClass = $dtoClass;
        $this->routeName = $routeName;
        $this->cachePrefix = Str::snake(class_basename($modelClass));
    }

    /**
     * Display a listing with performance optimization
     */
    public function index(Request $request): Response
    {
        $cacheKey = $this->generateCacheKey('index', $request->all());
        
        $data = Cache::remember($cacheKey, $this->cacheTtl, function () use ($request) {
            return $this->service->getAll($request);
        });

        return Inertia::render($this->viewName . '/Index', [
            $this->dataVariableName => $data,
            'filters' => $this->getFilters($request),
            'meta' => $this->getIndexMeta(),
        ]);
    }

    /**
     * Show the form for creating a new resource
     */
    public function create(): Response
    {
        return Inertia::render($this->viewName . '/Create', [
            'meta' => $this->getCreateMeta(),
        ]);
    }

    /**
     * Store a newly created resource
     */
    public function store(Request $request): RedirectResponse
    {
        try {
            $validatedData = $this->validateRequest($request, 'create');
            
            $payload = $this->preparePayload($validatedData, 'create');
            $resource = $this->service->create($payload);

            $this->clearCaches();
            $this->logActivity('created', $resource);

            return $this->redirectWithSuccess(
                'index',
                ucfirst($this->dataVariableName) . ' created successfully.'
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->handleValidationError($e);
        } catch (\Exception $e) {
            return $this->handleError($e, 'create');
        }
    }

    /**
     * Display the specified resource
     */
    public function show($id): Response
    {
        $cacheKey = $this->generateCacheKey('show', ['id' => $id]);
        
        $resource = Cache::remember($cacheKey, $this->cacheTtl, function () use ($id) {
            return $this->service->getById($id);
        });

        $propName = lcfirst(class_basename($this->modelClass));

        return Inertia::render($this->viewName . '/Show', [
            $propName => $resource,
            'meta' => $this->getShowMeta($resource),
        ]);
    }

    /**
     * Show the form for editing the specified resource
     */
    public function edit($id): Response
    {
        $resource = $this->service->getById($id);
        $propName = lcfirst(class_basename($this->modelClass));

        return Inertia::render($this->viewName . '/Edit', [
            $propName => $resource,
            'meta' => $this->getEditMeta($resource),
        ]);
    }

    /**
     * Update the specified resource
     */
    public function update(Request $request, $id): RedirectResponse
    {
        try {
            $resource = $this->service->getById($id);
            $validatedData = $this->validateRequest($request, 'update', $resource);
            
            $payload = $this->preparePayload($validatedData, 'update');
            $payload = array_filter($payload, fn($value) => !is_null($value));

            $updatedResource = $this->service->update($id, $payload);

            $this->clearCaches();
            $this->logActivity('updated', $updatedResource);

            return $this->redirectWithSuccess(
                'index',
                ucfirst($this->dataVariableName) . ' updated successfully.'
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->handleValidationError($e);
        } catch (\Exception $e) {
            return $this->handleError($e, 'update');
        }
    }

    /**
     * Remove the specified resource
     */
    public function destroy($id): RedirectResponse
    {
        try {
            $resource = $this->service->getById($id);
            $this->service->delete($id);

            $this->clearCaches();
            $this->logActivity('deleted', $resource);

            return $this->redirectWithSuccess(
                'index',
                ucfirst($this->dataVariableName) . ' deleted successfully.',
                'danger'
            );
        } catch (\Exception $e) {
            return $this->handleError($e, 'delete');
        }
    }

    /**
     * Export resources
     */
    public function export(Request $request): mixed
    {
        try {
            return $this->service->export($request);
        } catch (\Exception $e) {
            Log::error('Export error: ' . $e->getMessage());
            return back()->with('banner', 'Export failed.')->with('bannerStyle', 'danger');
        }
    }

    /**
     * Bulk operations
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'action' => 'required|string|in:delete,update,export',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:' . (new $this->modelClass)->getTable() . ',id',
        ]);

        try {
            $result = $this->service->bulkAction(
                $request->input('action'),
                $request->input('ids'),
                $request->input('data', [])
            );

            $this->clearCaches();

            return response()->json([
                'success' => true,
                'message' => 'Bulk action completed successfully.',
                'result' => $result,
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk action error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Bulk action failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate cache key
     */
    protected function generateCacheKey(string $action, array $params = []): string
    {
        return $this->cachePrefix . '_' . $action . '_' . md5(serialize($params));
    }

    /**
     * Clear all related caches
     */
    protected function clearCaches(): void
    {
        Cache::tags([$this->cachePrefix])->flush();
    }

    /**
     * Get filters for index view
     */
    protected function getFilters(Request $request): array
    {
        return $request->only([
            'search', 'sort', 'direction', 'per_page',
            'sort_by', 'sort_order', 'active_only',
            'status', 'date_from', 'date_to'
        ]);
    }

    /**
     * Get meta data for index view
     */
    protected function getIndexMeta(): array
    {
        return [
            'title' => ucfirst(Str::plural($this->dataVariableName)),
            'breadcrumbs' => $this->getBreadcrumbs('index'),
            'permissions' => $this->getPermissions(),
        ];
    }

    /**
     * Get meta data for create view
     */
    protected function getCreateMeta(): array
    {
        return [
            'title' => 'Create ' . ucfirst($this->dataVariableName),
            'breadcrumbs' => $this->getBreadcrumbs('create'),
            'permissions' => $this->getPermissions(),
        ];
    }

    /**
     * Get meta data for show view
     */
    protected function getShowMeta($resource): array
    {
        return [
            'title' => 'View ' . ucfirst($this->dataVariableName),
            'breadcrumbs' => $this->getBreadcrumbs('show', $resource),
            'permissions' => $this->getPermissions(),
        ];
    }

    /**
     * Get meta data for edit view
     */
    protected function getEditMeta($resource): array
    {
        return [
            'title' => 'Edit ' . ucfirst($this->dataVariableName),
            'breadcrumbs' => $this->getBreadcrumbs('edit', $resource),
            'permissions' => $this->getPermissions(),
        ];
    }

    /**
     * Get breadcrumbs
     */
    protected function getBreadcrumbs(string $action, $resource = null): array
    {
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => ucfirst(Str::plural($this->dataVariableName)), 'url' => route('admin.' . $this->getRouteName() . '.index')],
        ];

        switch ($action) {
            case 'create':
                $breadcrumbs[] = ['label' => 'Create', 'url' => null];
                break;
            case 'show':
            case 'edit':
                $label = $resource->name ?? $resource->title ?? $resource->id ?? 'View';
                $breadcrumbs[] = ['label' => $label, 'url' => null];
                break;
        }

        return $breadcrumbs;
    }

    /**
     * Get user permissions for current resource
     */
    protected function getPermissions(): array
    {
        $basePermission = Str::plural($this->dataVariableName);
        
        return [
            'create' => auth()->user()->can('create ' . $basePermission),
            'view' => auth()->user()->can('view ' . $basePermission),
            'update' => auth()->user()->can('update ' . $basePermission),
            'delete' => auth()->user()->can('delete ' . $basePermission),
            'export' => auth()->user()->can('export ' . $basePermission),
        ];
    }

    /**
     * Prepare payload for service layer
     */
    protected function preparePayload(array $validatedData, string $action): array
    {
        if (!$this->dtoClass) {
            return $validatedData;
        }

        if (method_exists($this->dtoClass, 'fromArray')) {
            $dto = $this->dtoClass::fromArray($validatedData);
            return $dto->toArray();
        }

        return $validatedData;
    }

    /**
     * Validate request using rules class
     */
    protected function validateRequest(Request $request, string $method, $model = null): array
    {
        $methodName = $method === 'create' ? 'createRules' : 'updateRules';
        
        if (method_exists($this->rulesClass, $methodName)) {
            $rules = $this->rulesClass::$methodName($model?->id);
        } else {
            $rules = $this->rulesClass::rules($method, $model);
        }

        $messages = method_exists($this->rulesClass, 'messages') 
            ? $this->rulesClass::messages() 
            : [];

        $attributes = method_exists($this->rulesClass, 'attributes')
            ? $this->rulesClass::attributes()
            : [];

        return $request->validate($rules, $messages, $attributes);
    }

    /**
     * Get route name
     */
    protected function getRouteName(): string
    {
        return $this->routeName ?: Str::kebab(Str::plural(class_basename($this->modelClass)));
    }

    /**
     * Redirect with success message
     */
    protected function redirectWithSuccess(string $route, string $message, string $style = 'success'): RedirectResponse
    {
        return redirect()
            ->route('admin.' . $this->getRouteName() . '.' . $route)
            ->with('banner', $message)
            ->with('bannerStyle', $style);
    }

    /**
     * Handle validation errors
     */
    protected function handleValidationError(\Illuminate\Validation\ValidationException $e): RedirectResponse
    {
        return back()
            ->withErrors($e->errors())
            ->withInput()
            ->with('banner', 'Validation failed. Please check your input.')
            ->with('bannerStyle', 'danger');
    }

    /**
     * Handle general errors
     */
    protected function handleError(\Exception $e, string $action): RedirectResponse
    {
        Log::error("Error in {$action} action: " . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);

        return back()
            ->withInput()
            ->with('banner', 'An unexpected error occurred: ' . $e->getMessage())
            ->with('bannerStyle', 'danger');
    }

    /**
     * Log activity
     */
    protected function logActivity(string $action, $resource): void
    {
        if (class_exists(\Spatie\Activitylog\Models\Activity::class)) {
            activity()
                ->performedOn($resource)
                ->log(ucfirst($action) . ' ' . $this->dataVariableName);
        }
    }
}